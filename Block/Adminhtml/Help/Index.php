<?php
/**
 * Product Search - Block/Adminhtml/Help/Index.php.
 *
 * @author    Mihai Calin SIMION <simion.mihai.calin@gmail.com> | https://www.smcstylus.com/
 * @copyright Copyright (c) 2026 Mihai Calin SIMION
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-product-search
 */
declare(strict_types=1);
namespace SMCstylus\ProductSearch\Block\Adminhtml\Help;

use SMCstylus\MainCore\Block\Adminhtml\AbstractHelp;

class Index extends AbstractHelp
{
    public function getModuleSystemName(): string
    {
        return 'SMCstylus_ProductSearch';
    }

    public function getIconClass(): string
    {
        return 'ri-search-line';
    }

    public function getConfigUrl(): ?string
    {
        return $this->getUrl('adminhtml/system_config/edit', ['section' => 'smc_productsearch']);
    }

    public function getAboutUrl(): ?string
    {
        return $this->getUrl('smcproductsearch/about/index');
    }

    public function getDocSections(): array
    {
        return [
            [
                'id' => 'overview',
                'title' => (string)__('What it does'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('The search box suggests products while the customer types. The suggestion window replaces the native one on the same field; the form, the `q` parameter and the results page are the ones of the theme. With the module off on a Store View, the native behaviour is back.')],
                    ['type' => 'p', 'text' => (string)__('Every typed word also matches the beginning of a word anywhere in the product\'s searchable text, in addition to the native match. A whole word that matches still ranks above a word start.')],
                    ['type' => 'note', 'text' => (string)__('All settings are per Store View: choose the Store View in the scope selector, uncheck Use Default beside a field and save the value that store needs.')],
                ],
            ],
            [
                'id' => 'general',
                'title' => (string)__('General and Suggestions'),
                'blocks' => [
                    ['type' => 'table', 'head' => [(string)__('Setting'), (string)__('Effect')], 'rows' => [
                        [(string)__('Enabled'), (string)__('Turns the suggestion window on for the Store View.')],
                        [(string)__('Minimum characters'), (string)__('The window opens after this many characters (2 to 10, default 3) and closes below it.')],
                        [(string)__('Also apply to the results page'), (string)__('Yes: the results page, the advanced search and the GraphQL search use the word-start matching and the Results page restriction. No: they stay native.')],
                        [(string)__('Items per load'), (string)__('How many products (and blog posts) each load adds, 1 to 20.')],
                        [(string)__('Show "Load more"'), (string)__('Adds a button that loads the next items for the same term.')],
                        [(string)__('Limit the suggestions / Maximum suggestions'), (string)__('"Load more" stops at this many items for one term (200 to 10,000, default 500); with the limit off it stops at 10,000, the most the search engine returns. The button is hidden when nothing more is left or the limit is reached.')],
                        [(string)__('Suggestions: search in / Results page: search in'), (string)__('Yes or No for each field: name, SKU, description, short description, URL key, category names, the other searchable attributes, and matching the beginning of words. The name always weighs ten times any other field. Switching the category names on or off asks for a reindex of Catalog Search.')],
                        [(string)__('Show the image / Image size'), (string)__('A square picture of 40, 56, 72 or 96 pixels; the store placeholder when a product has none.')],
                    ]],
                ],
            ],
            [
                'id' => 'price',
                'title' => (string)__('Price'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('With Show the price on, each row shows the final price in the Store View currency and tax display, and the regular price struck through when the product is discounted. Turn it off on a catalog-only Store View.')],
                    ['type' => 'p', 'text' => (string)__('Per box shows the price of the product. Per unit of measure divides it by the value of the quantity-per-box attribute you choose, and writes the unit label after it. A comma is accepted as the decimal separator in that attribute.')],
                    ['type' => 'note', 'text' => (string)__('A product without a positive quantity shows its whole price with no label. The save is refused when Per unit of measure has no attribute.')],
                ],
            ],
            [
                'id' => 'restrictions',
                'title' => (string)__('Restrictions'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('There are two independent restrictions with the same fields: one for the suggestion window and one for the results page (used only while Also apply to the results page is Yes). The default is No restriction.')],
                    ['type' => 'ul', 'items' => [
                        (string)__('**By attribute**: pick the allowed values. They are grouped by attribute, and all of them must belong to the same attribute.'),
                        (string)__('**By category**: pick the allowed categories. A product matches in one of them or in a subcategory.'),
                    ]],
                    ['type' => 'p', 'text' => (string)__('The restriction is applied inside the search request, before paging and counting, so totals, pages and layered-navigation counters follow it.')],
                    ['type' => 'warn', 'text' => (string)__('The save is refused, and the previous values are kept, when a mode has no values or categories, or when the values belong to two attributes.')],
                    ['type' => 'note', 'text' => (string)__('The first time an attribute is used by a restriction, the search index is marked invalid and a message tells you so. Until it is rebuilt, a restriction by that attribute matches no product, so what it restricts shows no results (never unrestricted ones). With the Magento cron running, the job indexer_reindex_all_invalid rebuilds the index within about a minute; otherwise run bin/magento indexer:reindex catalogsearch_fulltext.')],
                    ['type' => 'warn', 'text' => (string)__('When the settings are locked in env.php or config.php, or written without the admin Save (a script or a direct database write), the attribute may not be indexed and the restriction by it may not be applied: run bin/magento indexer:reindex catalogsearch_fulltext, then bin/magento cache:clean config.')],
                ],
            ],
            [
                'id' => 'blog',
                'title' => (string)__('Blog posts'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('Show blog posts adds a Posts section below the products. It needs the Blog on Steroids module (SMCstylus_Blog) enabled: otherwise the setting is shown disabled. The section also stays hidden on a Store View where the blog is off or no post matches.')],
                ],
            ],
            [
                'id' => 'caches',
                'title' => (string)__('Caches'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('After you change any setting, the cached suggestion answers are purged automatically. Some settings (minimum characters, labels, image size) are part of every page, so Magento marks the Page Cache as invalid: refresh it in System > Cache Management when it asks, so pages pick up the new display settings. A price, stock or visibility change of a shown product also empties its answers. An empty answer is kept for five minutes at most, a full one for an hour at most.')],
                    ['type' => 'code', 'text' => 'bin/magento cache:clean config full_page'],
                ],
            ],
        ];
    }
}
