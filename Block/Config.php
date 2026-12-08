<?php
/**
 * Product Search - Block/Config.php.
 *
 * @author    Mihai Calin SIMION <simion.mihai.calin@gmail.com> | https://www.smcstylus.com/
 * @copyright Copyright (c) 2026 Mihai Calin SIMION
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-product-search
 */
declare(strict_types=1);
namespace SMCstylus\ProductSearch\Block;

use Magento\Framework\Serialize\Serializer\Json;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use SMCstylus\ProductSearch\Model\Config as ModuleConfig;
use SMCstylus\ProductSearch\Model\Suggest\PostSuggest;

/**
 * Options of the storefront suggestions script, printed as a data attribute (no inline script, CSP-safe) on every
 * page. The script itself is loaded only when the shopper uses the search field.
 */
class Config extends Template
{
    public function __construct(
        Context $context,
        private readonly ModuleConfig $config,
        private readonly PostSuggest $posts,
        private readonly Json $json,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /** JSON of the script options, or '' when the module is off for the store view (the native search stays). */
    public function getJsonConfig(): string
    {
        $storeId = (int)$this->_storeManager->getStore()->getId();
        if (!$this->config->isEnabled($storeId)) {
            return '';
        }
        return $this->json->serialize([
            'url' => $this->getUrl('smcproductsearch/suggest/index', ['_secure' => $this->getRequest()->isSecure()]),
            'minChars' => $this->config->getMinChars($storeId),
            'showImage' => $this->config->showImage($storeId),
            'imageSize' => $this->config->getImageSize($storeId),
            'showLoadMore' => $this->config->showLoadMore($storeId),
            'showBlog' => $this->posts->isAvailable($storeId),
            'labels' => [
                'products' => (string)__('Products'),
                'articles' => (string)__('Articles'),
                'loadMore' => (string)__('Load more'),
                'seeAll' => (string)__('See all results for “%1”'),
                'none' => (string)__('No products found'),
            ],
        ]);
    }
}
