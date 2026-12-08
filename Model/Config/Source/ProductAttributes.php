<?php
/**
 * Product Search - Model/Config/Source/ProductAttributes.php.
 *
 * @author    Mihai Calin SIMION <simion.mihai.calin@gmail.com> | https://www.smcstylus.com/
 * @copyright Copyright (c) 2026 Mihai Calin SIMION
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-product-search
 */
declare(strict_types=1);
namespace SMCstylus\ProductSearch\Model\Config\Source;

use Magento\Catalog\Model\ResourceModel\Product\Attribute\CollectionFactory;
use Magento\Framework\Data\OptionSourceInterface;

/**
 * User-defined text, price and decimal product attributes: candidates for the quantity per box.
 */
class ProductAttributes implements OptionSourceInterface
{
    public function __construct(private readonly CollectionFactory $collectionFactory)
    {
    }

    public function toOptionArray(): array
    {
        $collection = $this->collectionFactory->create()
            ->addFieldToFilter('main_table.is_user_defined', 1)
            ->addFieldToFilter('main_table.frontend_input', ['in' => ['text', 'price']])
            ->addFieldToFilter('main_table.backend_type', ['in' => ['varchar', 'decimal']])
            ->setOrder('main_table.frontend_label', 'ASC');
        $options = [['value' => '', 'label' => __('-- Please Select --')]];
        foreach ($collection as $attribute) {
            $code = (string)$attribute->getAttributeCode();
            $options[] = ['value' => $code, 'label' => trim((string)$attribute->getFrontendLabel() . ' (' . $code . ')')];
        }
        return $options;
    }
}
