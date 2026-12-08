<?php
/**
 * Product Search - Block/Adminhtml/About/Index.php.
 *
 * @author    Mihai Calin SIMION <simion.mihai.calin@gmail.com> | https://www.smcstylus.com/
 * @copyright Copyright (c) 2026 Mihai Calin SIMION
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-product-search
 */
declare(strict_types=1);
namespace SMCstylus\ProductSearch\Block\Adminhtml\About;

use SMCstylus\MainCore\Block\Adminhtml\AbstractAbout;

class Index extends AbstractAbout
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

    public function getHelpUrl(): ?string
    {
        return $this->getUrl('smcproductsearch/help/index');
    }

    public function getCapabilityGroups(): array
    {
        return [
            [
                'label' => (string)__('Suggestions'),
                'items' => [
                    ['icon' => 'ri-shopping-bag-line', 'title' => (string)__('Products only'), 'text' => (string)__('The search box suggests products, with a link to the full results. Nothing else mixes into the list unless you turn blog posts on.')],
                    ['icon' => 'ri-text', 'title' => (string)__('Matches the start of a word'), 'text' => (string)__('Typing "lumin" finds a product that mentions "Luminous" anywhere in its searchable text, not only in its name.')],
                    ['icon' => 'ri-add-circle-line', 'title' => (string)__('Load more'), 'text' => (string)__('Shows a few products and loads the next ones on request, so the first answer is fast.')],
                ],
            ],
            [
                'label' => (string)__('What each row shows'),
                'items' => [
                    ['icon' => 'ri-image-line', 'title' => (string)__('Image'), 'text' => (string)__('A small square picture of the product, in the size you choose, with the store placeholder when there is none.')],
                    ['icon' => 'ri-price-tag-3-line', 'title' => (string)__('Price'), 'text' => (string)__('The price per box or per unit of measure, with the old price struck through while a discount lasts. Off by default.')],
                    ['icon' => 'ri-article-line', 'title' => (string)__('Blog posts'), 'text' => (string)__('Optional list of matching posts below the products, when the blog module is on for the Store View.')],
                ],
            ],
            [
                'label' => (string)__('Control'),
                'items' => [
                    ['icon' => 'ri-filter-3-line', 'title' => (string)__('Restrictions'), 'text' => (string)__('Limit what the suggestions, and optionally the results page, may return: by the values of one attribute or by category.')],
                    ['icon' => 'ri-store-2-line', 'title' => (string)__('Per Store View'), 'text' => (string)__('Every setting can be different on each Store View, and switching the module off gives back the native search.')],
                ],
            ],
        ];
    }

    public function getSetupSteps(): array
    {
        return [
            [
                'title' => (string)__('Review the settings'),
                'text' => (string)__('Open the settings and check the minimum characters, the image and the price options. Use the Store View selector to differ per store.'),
                'url' => $this->getConfigUrl(),
                'link' => (string)__('Open settings'),
            ],
            [
                'title' => (string)__('Restrict what is found'),
                'text' => (string)__('Optional. Pick the attribute values or categories the search may return. Saving values of two attributes, or an empty restriction, is refused.'),
            ],
            [
                'title' => (string)__('Read the Help page'),
                'text' => (string)__('The Help page explains every setting, the search reindex a new restriction attribute triggers, and the caches to clean.'),
                'url' => $this->getHelpUrl(),
                'link' => (string)__('Open Help'),
            ],
        ];
    }
}
