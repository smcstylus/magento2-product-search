<?php
/**
 * Product Search - Model/Config/Source/PriceUnit.php.
 *
 * @author    Mihai Calin SIMION <simion.mihai.calin@gmail.com> | https://www.smcstylus.com/
 * @copyright Copyright (c) 2026 Mihai Calin SIMION
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-product-search
 */
declare(strict_types=1);
namespace SMCstylus\ProductSearch\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

class PriceUnit implements OptionSourceInterface
{
    public function toOptionArray(): array
    {
        return [
            ['value' => 'box', 'label' => __('Per box (the product price)')],
            ['value' => 'unit', 'label' => __('Per unit of measure')],
        ];
    }
}
