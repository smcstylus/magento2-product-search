<?php
/**
 * Product Search - Model/Config/Source/Categories.php.
 *
 * @author    Mihai Calin SIMION <simion.mihai.calin@gmail.com> | https://www.smcstylus.com/
 * @copyright Copyright (c) 2026 Mihai Calin SIMION
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-product-search
 */
declare(strict_types=1);
namespace SMCstylus\ProductSearch\Model\Config\Source;

use Magento\Catalog\Model\ResourceModel\Category\CollectionFactory;
use Magento\Framework\Data\OptionSourceInterface;

/**
 * Every category except the tree root, in tree order, the label indented by depth.
 */
class Categories implements OptionSourceInterface
{
    public function __construct(private readonly CollectionFactory $collectionFactory)
    {
    }

    public function toOptionArray(): array
    {
        $collection = $this->collectionFactory->create()
            ->setStoreId(0)
            ->addAttributeToSelect('name')
            ->addFieldToFilter('entity_id', ['neq' => 1])
            ->setOrder('path', 'ASC');
        $options = [];
        foreach ($collection as $category) {
            $options[] = [
                'value' => (int)$category->getId(),
                'label' => str_repeat("\u{00A0}\u{00A0}\u{00A0}", max(0, (int)$category->getLevel() - 1)) . $category->getName(),
            ];
        }
        return $options;
    }
}
