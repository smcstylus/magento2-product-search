<?php
/**
 * Product Search - Model/RestrictionAttributeResolver.php.
 *
 * @author    Mihai Calin SIMION <simion.mihai.calin@gmail.com> | https://www.smcstylus.com/
 * @copyright Copyright (c) 2026 Mihai Calin SIMION
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-product-search
 */
declare(strict_types=1);
namespace SMCstylus\ProductSearch\Model;

use Magento\Framework\App\ResourceConnection;

/**
 * Maps attribute option ids to the attribute that owns them, and lists the attributes used by saved restrictions.
 */
class RestrictionAttributeResolver
{
    private const PATHS = [
        'restrict_suggest' => ['smc_productsearch/restrict_suggest/mode', 'smc_productsearch/restrict_suggest/option_ids'],
        'restrict_results' => ['smc_productsearch/restrict_results/mode', 'smc_productsearch/restrict_results/option_ids'],
    ];

    /** @var array<string,string[]> */
    private array $codes = [];

    public function __construct(private readonly ResourceConnection $resource)
    {
    }

    /**
     * @param int[] $optionIds
     * @return string[] distinct attribute codes owning these options
     */
    public function getAttributeCodes(array $optionIds): array
    {
        $optionIds = array_values(array_filter(array_map('intval', $optionIds)));
        if (!$optionIds) {
            return [];
        }
        $key = implode(',', $optionIds);
        if (!isset($this->codes[$key])) {
            $db = $this->resource->getConnection();
            $select = $db->select()->distinct()
                ->from(['o' => $this->resource->getTableName('eav_attribute_option')], [])
                ->join(['a' => $this->resource->getTableName('eav_attribute')], 'a.attribute_id = o.attribute_id', ['attribute_code'])
                ->where('o.option_id IN (?)', $optionIds)
                ->order('a.attribute_code');
            $this->codes[$key] = array_map('strval', $db->fetchCol($select));
        }
        return $this->codes[$key];
    }

    /**
     * Codes of the attributes used by any attribute-mode restriction at any scope, read from core_config_data.
     * A scope without its own mode inherits the default one, and a scope without its own option ids inherits the default ones.
     *
     * @return string[]
     */
    public function getUsedAttributeCodes(): array
    {
        $db = $this->resource->getConnection();
        $select = $db->select()
            ->from($this->resource->getTableName('core_config_data'), ['path', 'scope', 'scope_id', 'value'])
            ->where('path IN (?)', array_merge(...array_values(self::PATHS)));
        $modes = [];
        $options = [];
        foreach ($db->fetchAll($select) as $row) {
            $scope = $row['scope'] . '|' . $row['scope_id'];
            foreach (self::PATHS as $group => [$modePath, $optionsPath]) {
                if ($row['path'] === $modePath) {
                    $modes[$group][$scope] = (string)$row['value'];
                } elseif ($row['path'] === $optionsPath) {
                    $options[$group][$scope] = (string)$row['value'];
                }
            }
        }
        $ids = [];
        foreach (array_keys(self::PATHS) as $group) {
            $defaultMode = $modes[$group]['default|0'] ?? Restriction::MODE_NONE;
            $scopes = array_unique(array_merge(array_keys($modes[$group] ?? []), array_keys($options[$group] ?? [])));
            foreach ($scopes as $scope) {
                if (($modes[$group][$scope] ?? $defaultMode) === Restriction::MODE_ATTRIBUTE) {
                    // A scope with its own mode but no own option ids inherits them from the default scope.
                    $ids = array_merge($ids, Restriction::parseIds($options[$group][$scope] ?? $options[$group]['default|0'] ?? ''));
                }
            }
        }
        return $this->getAttributeCodes(array_values(array_unique($ids)));
    }
}
