<?php
/**
 * Product Search - Model/Suggest/ProductFormatter.php.
 *
 * @author    Mihai Calin SIMION <simion.mihai.calin@gmail.com> | https://www.smcstylus.com/
 * @copyright Copyright (c) 2026 Mihai Calin SIMION
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-product-search
 */
declare(strict_types=1);
namespace SMCstylus\ProductSearch\Model\Suggest;

use Magento\Catalog\Helper\Image as ImageHelper;
use Magento\Catalog\Model\Product;
use Magento\Framework\Pricing\Helper\Data as PriceHelper;
use SMCstylus\ProductSearch\Model\Config;

/**
 * One product of the suggestions window: name, link, thumbnail and price, as the storefront shows them.
 */
class ProductFormatter
{
    public function __construct(
        private readonly Config $config,
        private readonly ImageHelper $imageHelper,
        private readonly PriceHelper $priceHelper
    ) {
    }

    /**
     * The store view must be the current (or emulated) one: the price comes from the product's PriceInfo
     * and is formatted in that store's currency.
     *
     * @return array{id: int, name: string, url: string, image: ?array, price: ?array}
     */
    public function format(Product $product, int $storeId): array
    {
        return [
            'id' => (int)$product->getId(),
            'name' => (string)$product->getName(),
            'url' => (string)$product->getProductUrl(),
            'image' => $this->config->showImage($storeId) ? $this->image($product, $storeId) : null,
            'price' => $this->config->showPrice($storeId) ? $this->price($product, $storeId) : null,
        ];
    }

    private function image(Product $product, int $storeId): array
    {
        $size = $this->config->getImageSize($storeId);
        // the shared helper is reset by every init(); a missing picture gives the store's placeholder
        $url = fn(int $px): string => $this->imageHelper->init($product, 'product_small_image')->resize($px)->getUrl();
        $src = $url($size);
        return ['src' => $src, 'srcset' => $src . ' 1x, ' . $url($size * 2) . ' 2x', 'size' => $size];
    }

    private function price(Product $product, int $storeId): array
    {
        $attribute = $this->config->getQtyAttribute($storeId);
        $qty = $this->config->getPriceUnit($storeId) === 'unit' && $attribute !== ''
            ? PriceCalculator::quantity($product->getData($attribute))
            : null; // no usable quantity: the full price, no suffix
        $suffix = $qty === null ? '' : $this->config->getUnitLabel($storeId);
        $money = fn(float $value): string => $this->priceHelper->currency(
            $qty === null ? $value : PriceCalculator::perUnit($value, $qty),
            true,
            false
        ) . $suffix;
        $info = $product->getPriceInfo();
        $regular = (float)$info->getPrice('regular_price')->getAmount()->getValue();
        $final = (float)$info->getPrice('final_price')->getAmount()->getValue();
        return ['final' => $money($final), 'regular' => $regular > $final ? $money($regular) : null];
    }
}
