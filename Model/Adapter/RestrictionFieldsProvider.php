<?php
/**
 * Product Search - Model/Adapter/RestrictionFieldsProvider.php.
 *
 * @author    Mihai Calin SIMION <simion.mihai.calin@gmail.com> | https://www.smcstylus.com/
 * @copyright Copyright (c) 2026 Mihai Calin SIMION
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-product-search
 */
declare(strict_types=1);
namespace SMCstylus\ProductSearch\Model\Adapter;

use Magento\AdvancedSearch\Model\Adapter\DataMapper\AdditionalFieldsProviderInterface;
use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\EntityManager\MetadataPool;
use SMCstylus\ProductSearch\Model\Restriction;
use SMCstylus\ProductSearch\Model\RestrictionAttributeResolver;

/**
 * Adds one integer field per attribute used by a restriction to every product document of the search index:
 * the option ids of the product (store value, else the default one).
 */
class RestrictionFieldsProvider implements AdditionalFieldsProviderInterface
{
    public function __construct(
        private readonly RestrictionAttributeResolver $resolver,
        private readonly ResourceConnection $resource,
        private readonly MetadataPool $metadataPool
    ) {
    }

    /**
     * @param int[] $productIds
     * @param int|string $storeId
     * @return array<int,array<string,int[]>> [productId => [fieldName => optionIds]]
     */
    public function getFields(array $productIds, $storeId): array
    {
        $productIds = array_values(array_unique(array_map('intval', $productIds)));
        $codes = $productIds ? $this->resolver->getUsedAttributeCodes() : [];
        if (!$codes) {
            return [];
        }
        $db = $this->resource->getConnection();
        $linkField = $this->metadataPool->getMetadata(ProductInterface::class)->getLinkField();
        $entity = $this->resource->getTableName('catalog_product_entity');
        $attributes = $db->fetchAll(
            $db->select()
                ->from($this->resource->getTableName('eav_attribute'), ['attribute_id', 'attribute_code', 'backend_type'])
                ->where('entity_type_id = ?', (int)$db->fetchOne($db->select()->from($this->resource->getTableName('eav_entity_type'), 'entity_type_id')->where('entity_type_code = ?', 'catalog_product')))
                ->where('attribute_code IN (?)', $codes)
        );
        $result = [];
        foreach ($attributes as $attribute) {
            // select is stored in the int table, multiselect (a comma list) in the varchar one
            if (!in_array($attribute['backend_type'], ['int', 'varchar'], true)) {
                continue;
            }
            $select = $db->select()
                ->from(['v' => $this->resource->getTableName('catalog_product_entity_' . $attribute['backend_type'])], ['store_id', 'value'])
                ->join(['e' => $entity], 'e.' . $linkField . ' = v.' . $linkField, ['entity_id'])
                ->where('v.attribute_id = ?', (int)$attribute['attribute_id'])
                ->where('v.store_id IN (?)', [0, (int)$storeId])
                ->where('e.entity_id IN (?)', $productIds)
                ->order('v.store_id ASC'); // the store row comes last and wins
            if ($linkField !== 'entity_id') {
                $now = time();
                $select->where('e.created_in <= ?', $now)->where('e.updated_in > ?', $now); // the active content version
            }
            $values = [];
            foreach ($db->fetchAll($select) as $row) {
                $values[(int)$row['entity_id']] = (string)$row['value'];
            }
            foreach ($values as $productId => $value) {
                $ids = Restriction::parseIds($value);
                if ($ids) {
                    $result[$productId][Restriction::fieldName((string)$attribute['attribute_code'])] = $ids;
                }
            }
        }
        return $result;
    }
}
