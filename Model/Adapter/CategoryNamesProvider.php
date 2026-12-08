<?php
/**
 * Product Search - Model/Adapter/CategoryNamesProvider.php.
 *
 * @author    Mihai Calin SIMION <simion.mihai.calin@gmail.com> | https://www.smcstylus.com/
 * @copyright Copyright (c) 2026 Mihai Calin SIMION
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-product-search
 */
declare(strict_types=1);
namespace SMCstylus\ProductSearch\Model\Adapter;

use Magento\AdvancedSearch\Model\Adapter\DataMapper\AdditionalFieldsProviderInterface;
use Magento\Framework\App\ResourceConnection;
use SMCstylus\ProductSearch\Model\Config;

/**
 * Adds the names of a product's categories (the Store View name, else the default one) as one text field of the search
 * index, on the Store Views where "Category names" is switched on for the suggestions or the results page. Magento
 * indexes its own `name_category_<id>` fields without making them searchable; this field is searchable (the engine's
 * dynamic string mapping). Changing the switch needs a reindex (Observer\ConfigChanged asks for it).
 */
class CategoryNamesProvider implements AdditionalFieldsProviderInterface
{
    public const FIELD = 'smc_ps_categories';

    public function __construct(
        private readonly Config $config,
        private readonly ResourceConnection $resource
    ) {
    }

    /**
     * @param int[] $productIds
     * @param int|string $storeId
     * @return array<int,array<string,string>> [productId => [field => names]]
     */
    public function getFields(array $productIds, $storeId): array
    {
        $storeId = (int)$storeId;
        if (!$productIds || !$this->config->searchesCategoryNames($storeId)) {
            return [];
        }
        $db = $this->resource->getConnection();
        $nameId = (int)$db->fetchOne(
            'SELECT attribute_id FROM ' . $this->resource->getTableName('eav_attribute')
            . " WHERE attribute_code = 'name' AND entity_type_id = 3"
        );
        // ponytail: categories by entity_id (Open Source); Commerce staging would need the row_id link
        $select = $db->select()
            ->from(['cp' => $this->resource->getTableName('catalog_category_product')], ['product_id'])
            ->join(['c' => $this->resource->getTableName('catalog_category_entity')], 'c.entity_id = cp.category_id AND c.level >= 2', [])
            ->join(['n' => $this->resource->getTableName('catalog_category_entity_varchar')], 'n.entity_id = c.entity_id AND n.attribute_id = ' . $nameId . ' AND n.store_id IN (0, ' . $storeId . ')', ['category_id' => 'n.entity_id', 'store_id', 'value'])
            ->where('cp.product_id IN (?)', array_map('intval', $productIds))
            ->order('n.store_id ASC'); // the Store View name comes last and wins
        $names = [];
        foreach ($db->fetchAll($select) as $row) {
            $names[(int)$row['product_id']][(int)$row['category_id']] = trim((string)$row['value']);
        }
        $result = [];
        foreach ($names as $productId => $byCategory) {
            $text = implode(' | ', array_unique(array_filter($byCategory)));
            if ($text !== '') {
                $result[$productId] = [self::FIELD => $text];
            }
        }
        return $result;
    }
}
