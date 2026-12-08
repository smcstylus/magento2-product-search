<?php
/**
 * Product Search - Model/Config/Source/RestrictionMode.php.
 *
 * @author    Mihai Calin SIMION <simion.mihai.calin@gmail.com> | https://www.smcstylus.com/
 * @copyright Copyright (c) 2026 Mihai Calin SIMION
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-product-search
 */
declare(strict_types=1);
namespace SMCstylus\ProductSearch\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;
use SMCstylus\ProductSearch\Model\Restriction;

class RestrictionMode implements OptionSourceInterface
{
    public function toOptionArray(): array
    {
        return [
            ['value' => Restriction::MODE_NONE, 'label' => __('No restriction')],
            ['value' => Restriction::MODE_ATTRIBUTE, 'label' => __('By attribute')],
            ['value' => Restriction::MODE_CATEGORY, 'label' => __('By category')],
        ];
    }
}
