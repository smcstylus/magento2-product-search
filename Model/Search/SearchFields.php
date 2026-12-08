<?php
/**
 * Product Search - Model/Search/SearchFields.php.
 *
 * @author    Mihai Calin SIMION <simion.mihai.calin@gmail.com> | https://www.smcstylus.com/
 * @copyright Copyright (c) 2026 Mihai Calin SIMION
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-product-search
 */
declare(strict_types=1);
namespace SMCstylus\ProductSearch\Model\Search;

use Magento\Framework\App\ResourceConnection;
use SMCstylus\ProductSearch\Model\Adapter\CategoryNamesProvider;

/**
 * The search request fields of each "Search in" group. The adapter's field mapper turns an attribute code into its
 * query field (a select or multiselect attribute is searched in its `<code>_value` text); the category names are the
 * module's own field (Adapter\CategoryNamesProvider). Read when the search requests are built (they are kept in the
 * config cache): a newly searchable attribute counts after `cache:clean config`.
 */
class SearchFields
{
    public const GROUPS = ['name', 'sku', 'description', 'short_description', 'url_key', 'categories', 'other'];
    private const OWN_GROUP = ['name', 'sku', 'description', 'short_description', 'url_key'];
    private const NOT_TEXT = ['status', 'tax_class_id', 'visibility', 'price', 'quantity_and_stock_status'];

    private ?array $fields = null;

    public function __construct(private readonly ResourceConnection $resource)
    {
    }

    /** @return array<string, string[]> group => request fields; a group without fields (none indexed) is left out */
    public function all(): array
    {
        if ($this->fields !== null) {
            return $this->fields;
        }
        $db = $this->resource->getConnection();
        $eav = $this->resource->getTableName('eav_attribute');
        $catalog = $this->resource->getTableName('catalog_eav_attribute');
        // indexed for search: the rule of Magento\CatalogSearch\Model\Search\Request\PartialSearchModifier; any other
        // attribute is mapped `index: false` and a match on it makes the engine reject the whole query
        $indexed = $db->fetchCol(
            "SELECT a.attribute_code FROM $eav a JOIN $catalog c ON c.attribute_id = a.attribute_id WHERE a.entity_type_id = 4"
            . ' AND (c.is_searchable = 1 OR c.is_visible_in_advanced_search = 1 OR c.is_filterable IN (1, 2) OR c.is_filterable_in_search = 1)'
        );
        $fields = [];
        foreach (self::OWN_GROUP as $code) {
            $fields[$code] = in_array($code, $indexed, true) ? [$code] : [];
        }
        $fields['categories'] = [CategoryNamesProvider::FIELD];
        $fields['other'] = $db->fetchCol(
            "SELECT a.attribute_code FROM $eav a JOIN $catalog c ON c.attribute_id = a.attribute_id"
            . ' WHERE a.entity_type_id = 4 AND c.is_searchable = 1'
            // select and multiselect are searched in their text `<code>_value`; a text input only with a text backend
            . " AND (a.frontend_input IN ('select', 'multiselect') OR (a.frontend_input IN ('text', 'textarea') AND a.backend_type IN ('varchar', 'text')))"
            . ' AND a.attribute_code NOT IN (' . implode(',', array_map([$db, 'quote'], array_merge(self::OWN_GROUP, self::NOT_TEXT))) . ')'
            . ' ORDER BY a.attribute_code'
        );
        return $this->fields = array_filter($fields);
    }
}
