<?php
/**
 * Product Search - Model/Config/Source/AttributeOptions.php.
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
 * Option groups for a multiselect: one group per user-defined select or multiselect product attribute, option_id as value.
 */
class AttributeOptions implements OptionSourceInterface
{
    public function __construct(private readonly CollectionFactory $collectionFactory)
    {
    }

    public function toOptionArray(): array
    {
        $collection = $this->collectionFactory->create()
            ->addFieldToFilter('main_table.is_user_defined', 1)
            ->addFieldToFilter('main_table.frontend_input', ['in' => ['select', 'multiselect']])
            ->setOrder('main_table.frontend_label', 'ASC');
        $groups = [];
        foreach ($collection as $attribute) {
            if ($attribute->getSourceModel() && $attribute->getSourceModel() !== \Magento\Eav\Model\Entity\Attribute\Source\Table::class) {
                continue;
            }
            $attribute->setStoreId(0);
            $values = [];
            foreach ($attribute->getSource()->getAllOptions(false) as $option) {
                $values[] = ['value' => (int)$option['value'], 'label' => (string)$option['label']];
            }
            if ($values) {
                $groups[] = ['label' => (string)($attribute->getFrontendLabel() ?: $attribute->getAttributeCode()), 'value' => $values];
            }
        }
        return $groups;
    }
}
