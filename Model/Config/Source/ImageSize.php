<?php
/**
 * Product Search - Model/Config/Source/ImageSize.php.
 *
 * @author    Mihai-Călin SIMION <smcstylus@gmail.com> | https://www.smcstylus.com
 * @copyright Copyright (c) 2026 Mihai-Călin SIMION
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-product-search
 */
declare(strict_types=1);
namespace SMCstylus\ProductSearch\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

class ImageSize implements OptionSourceInterface
{
    public function toOptionArray(): array
    {
        return array_map(static fn (int $size): array => ['value' => $size, 'label' => __('%1 px', $size)], [40, 56, 72, 96]);
    }
}
