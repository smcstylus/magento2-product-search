/**
 * Product Search - the suggestions dropdown of the header search field. Loaded by form-mini-mixin on the first use
 * of the field. Products (and, when on, blog posts) come from the module's endpoint, 'Load more' appends the next
 * page of one section, 'See all results' submits the search form.
 *
 * Every text from the server is set with .text() and every address only as an attribute, never as HTML.
 *
 * @author    Mihai Calin SIMION <simion.mihai.calin@gmail.com> | https://www.smcstylus.com/
 * @copyright Copyright (c) 2026 Mihai Calin SIMION
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-product-search
 */
define(['jquery'], function ($) {
    'use strict';

    var DEBOUNCE = 250,
        MIN_WIDTH = 280,
        PHONE = 480;

    /**
     * @param {Object} config  options printed by the Config block
     * @param {jQuery} input   the search field
     * @param {jQuery} form    the search form
     */
    return function (config, input, form) {
        var labels = config.labels,
            box = $('<div class="smc-ps-dropdown" id="smc-ps-list" role="listbox" hidden></div>'),
            state = {term: '', products: null, posts: null},
            seq = 0,          // bumped by every cancel(), i.e. by every new term and every close: an answer of an older one is dropped
            requests = [],
            nextId = 0,
            timer = null;

        /**
         * @param {String} url
         * @returns {String} the address when it is http(s) or relative, else '#'
         */
        function safeUrl(url) {
            return /^(https?:)?\/\/|^\//i.test(url) ? url : '#';
        }

        /**
         * Aborts what is in flight and invalidates its answers.
         *
         * @returns {Number} the new sequence number
         */
        function cancel() {
            requests.forEach(function (xhr) {
                xhr.abort();
            });
            requests = [];
            // a 'Load more' whose answer is dropped now must not leave its button disabled on a reused list
            ['products', 'posts'].forEach(function (type) {
                if (state[type]) {
                    state[type].busy = false;
                }
            });
            box.find('.smc-ps-more').prop('disabled', false);

            return ++seq;
        }

        /**
         * @param {String} type  'products' or 'posts'
         * @param {String} term
         * @param {Number} page
         * @returns {Promise} always resolves, with the answer or null when the request failed or was aborted
         */
        function fetchPage(type, term, page) {
            var done = $.Deferred();

            requests.push($.ajax({
                url: config.url,
                data: {q: term, type: type, p: page},
                dataType: 'json',
                cache: true // Magento sets cache:false for every ajax call; the answer is cacheable and a '_' parameter would defeat that
            }).done(function (data) {
                done.resolve(data);
            }).fail(function () {
                done.resolve(null);
            }));

            return done.promise();
        }

        /**
         * @returns {Boolean}
         */
        function isOpen() {
            return !box.prop('hidden');
        }

        /**
         * @param {jQuery} [row]  option to mark as the active one; none clears the mark
         */
        function setActive(row) {
            box.find('.smc-ps-active').removeClass('smc-ps-active').removeAttr('aria-selected');

            if (row && row.length) {
                row.addClass('smc-ps-active').attr('aria-selected', 'true');
                input.attr('aria-activedescendant', row.attr('id'));
                row[0].scrollIntoView({block: 'nearest'});
            } else {
                input.removeAttr('aria-activedescendant');
            }
        }

        /** Puts the dropdown under the field: field width (at least 280 px), the viewport width on a phone. */
        function place() {
            var wrap = box.offsetParent(),
                pos = input.position(),
                left = pos.left,
                width = input.outerWidth();

            if (window.innerWidth <= PHONE) {
                width = document.documentElement.clientWidth;
                left = -wrap[0].getBoundingClientRect().left - (parseFloat(wrap.css('border-left-width')) || 0);
            }
            box.css({top: pos.top + input.outerHeight(), left: left, width: Math.max(width, MIN_WIDTH)});
        }

        /** Shows the rendered list. */
        function show() {
            box.prop('hidden', false);
            place();
            input.attr('aria-expanded', 'true');
        }

        /** Hides the list, forgets the active row and drops what is still in flight, so a late answer cannot reopen it. */
        function close() {
            cancel();
            box.prop('hidden', true);
            setActive();
            input.attr('aria-expanded', 'false');
        }

        /**
         * @param {Object} item  product or post row of the endpoint
         * @returns {jQuery}
         */
        function row(item) {
            var link = $('<a class="smc-ps-row" role="option" tabindex="-1"></a>')
                    .attr({id: 'smc-ps-opt-' + (++nextId), href: safeUrl(String(item.url))}),
                text = $('<span class="smc-ps-text"></span>'),
                price = item.price;

            if (item.image) {
                link.append($('<img class="smc-ps-thumb" alt="" loading="lazy">').attr({
                    src: item.image.src,
                    srcset: item.image.srcset,
                    width: item.image.size,
                    height: item.image.size
                }));
            }
            text.append($('<span class="smc-ps-name"></span>').text(item.name));

            if (price) {
                text.append($('<span class="smc-ps-price"></span>')
                    .append($('<span class="smc-ps-final"></span>').text(price.final))
                    .append(price.regular ? $('<del class="smc-ps-regular"></del>').text(price.regular) : ''));
            }

            return link.append(text);
        }

        /**
         * @param {String} type  'products' or 'posts'
         * @param {Object} data  {items, hasMore}
         * @param {String} label
         * @param {Boolean} titled
         * @returns {jQuery}
         */
        function section(type, data, label, titled) {
            var wrap = $('<div class="smc-ps-section" role="group"></div>').attr({'aria-label': label, 'data-type': type});

            if (titled) {
                wrap.append($('<div class="smc-ps-title" aria-hidden="true"></div>').text(label));
            }

            if (!data.items.length) {
                wrap.append($('<div class="smc-ps-empty"></div>').text(labels.none));
            }

            data.items.forEach(function (item) {
                wrap.append(row(item));
            });

            if (data.hasMore) {
                wrap.append($('<button type="button" class="smc-ps-more" role="option" tabindex="-1"></button>')
                    .attr('id', 'smc-ps-opt-' + (++nextId)).data('type', type).text(labels.loadMore));
            }

            return wrap;
        }

        /** Rebuilds the whole list from the state of the current term. */
        function render() {
            var withPosts = state.posts && state.posts.items.length > 0;

            setActive(); // the old rows are gone: no stale aria-activedescendant
            box.empty().append(section('products', state.products, labels.products, withPosts));

            if (withPosts) {
                box.append(section('posts', state.posts, labels.articles, true));
            }
            box.append($('<div class="smc-ps-footer"></div>').append(
                $('<button type="button" class="smc-ps-all" role="option" tabindex="-1"></button>')
                    .attr('id', 'smc-ps-opt-' + (++nextId))
                    .text(labels.seeAll.replace('%1', function () {
                        return state.term; // a function: a term like "$&" must not be read as a replacement pattern
                    }))
            ));
        }

        /**
         * @param {Object} data  endpoint answer
         * @param {Number} page
         * @returns {Object}
         */
        function pageState(data, page) {
            return {items: data.items || [], hasMore: !!data.has_more && config.showLoadMore, page: page, busy: false};
        }

        /** Looks the current text of the field up, or closes the list below the minimum. */
        function run() {
            var term = $.trim(input.val()),
                mine;

            if (term.length < config.minChars) {
                close();

                return;
            }

            mine = cancel(); // a request of an earlier text must never land over this one, even when the list is reused

            if (term === state.term && state.products) {
                show();

                return;
            }

            $.when(fetchPage('products', term, 1), config.showBlog ? fetchPage('posts', term, 1) : null)
                .done(function (products, posts) {
                    if (mine !== seq) {
                        return;
                    }

                    if (!products) {
                        close();

                        return;
                    }
                    state = {
                        term: term,
                        products: pageState(products, 1),
                        posts: posts ? pageState(posts, 1) : null
                    };
                    nextId = 0;
                    render();
                    show();
                });
        }

        /**
         * Appends the next page of one section above its 'Load more' button.
         *
         * @param {jQuery} button
         */
        function loadMore(button) {
            var data = state[button.data('type')],
                mine = seq,
                wasActive = button.hasClass('smc-ps-active');

            if (data.busy) {
                return;
            }
            data.busy = true;
            button.prop('disabled', true);

            fetchPage(button.data('type'), state.term, data.page + 1).done(function (answer) {
                var fresh;

                if (mine !== seq) {
                    return;
                }
                data.busy = false;

                if (!answer) {
                    button.prop('disabled', false);

                    return;
                }
                data.page++;
                data.hasMore = !!answer.has_more;
                fresh = (answer.items || []).map(row);
                button.before(fresh);

                if (data.hasMore) {
                    button.prop('disabled', false);
                } else {
                    button.remove();

                    if (wasActive) {
                        setActive(fresh.length ? fresh[0] : box.find('.smc-ps-all'));
                    }
                }
            });
        }

        /**
         * @param {Number} step  1 down, -1 up; wraps around the rows and the buttons
         */
        function move(step) {
            var options = box.find('[role=option]').not(':disabled'),
                index = options.index(box.find('.smc-ps-active')) + step;

            if (index >= options.length) {
                index = 0;
            } else if (index < 0) {
                index = options.length - 1;
            }
            setActive(options.eq(index));
        }

        input.attr({
            role: 'combobox',
            'aria-autocomplete': 'list',
            'aria-haspopup': 'listbox',
            'aria-controls': 'smc-ps-list',
            'aria-expanded': 'false'
        });
        box[0].style.setProperty('--smc-ps-size', (config.showImage ? config.imageSize : 0) + 'px');
        input.after(box);

        input.on('input', function () {
            clearTimeout(timer);
            timer = setTimeout(run, DEBOUNCE);
        }).on('focus', function () {
            clearTimeout(timer);
            timer = setTimeout(run, 0);
        }).on('keydown', function (e) {
            var active = box.find('.smc-ps-active');

            if (e.key === 'Escape') {
                close();
            } else if (e.key === 'Tab') {
                close();
            } else if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                if (!isOpen() && state.products && $.trim(input.val()) === state.term) {
                    show();
                }

                if (isOpen()) {
                    move(e.key === 'ArrowDown' ? 1 : -1);
                    e.preventDefault();
                }
            } else if (e.key === 'Enter' && isOpen() && active.length) {
                e.preventDefault();
                active[0].click();
            }
        });

        box.on('mousedown', function (e) {
            e.preventDefault(); // the field keeps the focus while a row or a button is clicked
        }).on('click', '.smc-ps-more', function () {
            loadMore($(this));
        }).on('click', '.smc-ps-all', function () {
            form.trigger('submit');
        });

        form.on('submit', close);
        $(document).on('mousedown touchstart', function (e) {
            // also while the list is still loading (hidden): the click must drop the request, not just hide a list
            if (!$(e.target).closest(box).length && e.target !== input[0]) {
                close();
            }
        });
        $(window).on('resize', function () {
            if (isOpen()) {
                place();
            }
        });

        // the first keystroke that loaded this script was already typed
        timer = setTimeout(run, DEBOUNCE);
    };
});
