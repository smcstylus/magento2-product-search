/**
 * Product Search - wraps the native header search widget (Magento_Search/js/form-mini). With the module on, the
 * native term suggestions are switched off and the suggestions script is loaded on the first focus or keystroke;
 * the form, its submit and the theme's active state stay native. With the module off, nothing changes.
 *
 * @author    Mihai Calin SIMION <simion.mihai.calin@gmail.com> | https://www.smcstylus.com/
 * @copyright Copyright (c) 2026 Mihai Calin SIMION
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-product-search
 */
define(['jquery'], function ($) {
    'use strict';

    return function (quickSearch) {
        $.widget('mage.quickSearch', quickSearch, {
            /** @inheritdoc */
            _create: function () {
                var node = document.getElementById('smc-ps-config'),
                    config = null,
                    loading = false;

                this._super();

                try {
                    config = node ? JSON.parse(node.getAttribute('data-config')) : null;
                } catch (e) {
                    config = null;
                }

                if (!config) {
                    return;
                }

                this.smcSuggest = true;
                // the native widget keeps the button disabled until its own suggestions run; the term check is ours
                this.submitBtn.disabled = false;
                this.element.one('focus input', function () {
                    if (loading) {
                        return;
                    }
                    loading = true;
                    require(['SMCstylus_ProductSearch/js/suggest'], function (suggest) {
                        suggest(config, this.element, this.searchForm);
                    }.bind(this));
                }.bind(this));
            },

            /** @inheritdoc */
            _onPropertyChange: function () {
                return this.smcSuggest ? undefined : this._super();
            },

            /** @inheritdoc */
            _onKeyDown: function (e) {
                return this.smcSuggest ? true : this._super(e);
            }
        });

        return $.mage.quickSearch;
    };
});
