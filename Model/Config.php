<?php
/**
 * Product Search - Model/Config.php.
 *
 * @author    Mihai Calin SIMION <simion.mihai.calin@gmail.com> | https://www.smcstylus.com/
 * @copyright Copyright (c) 2026 Mihai Calin SIMION
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-product-search
 */
declare(strict_types=1);
namespace SMCstylus\ProductSearch\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;
use SMCstylus\ProductSearch\Model\Search\SearchFields;

/**
 * Store View settings of the module (Stores > Configuration > SMCstylus > Product Search).
 */
class Config
{
    public const SCOPE_SUGGEST = 'suggest';
    public const SCOPE_RESULTS = 'results';
    public const MAX_RESULT_WINDOW = 10000; // index.max_result_window of OpenSearch and Elasticsearch: a deeper page is an engine error

    private const ROOT = 'smc_productsearch/';
    private const IMAGE_SIZES = [40, 56, 72, 96];

    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly RestrictionAttributeResolver $resolver
    ) {
    }

    public function isEnabled(?int $storeId = null): bool
    {
        return $this->flag('general/enabled', $storeId);
    }

    public function getMinChars(?int $storeId = null): int
    {
        return $this->int('general/min_chars', 3, 2, 10, $storeId);
    }

    public function applyToResults(?int $storeId = null): bool
    {
        return $this->flag('general/apply_results', $storeId);
    }

    public function getPageSize(?int $storeId = null): int
    {
        return $this->int('suggest/page_size', 5, 1, 20, $storeId);
    }

    public function showLoadMore(?int $storeId = null): bool
    {
        return $this->flag('suggest/load_more', $storeId);
    }

    /** How many items "Load more" can reach for one term: the limit when it is on, else the engine's result window. */
    public function getSuggestionCap(?int $storeId = null): int
    {
        return $this->flag('suggest/limit_enabled', $storeId)
            ? $this->int('suggest/limit', 500, 200, self::MAX_RESULT_WINDOW, $storeId)
            : self::MAX_RESULT_WINDOW;
    }

    /**
     * The "Search in" groups switched on for the suggestions or the results page (see Search\SearchFields::GROUPS).
     *
     * @return string[]
     */
    public function getSearchGroups(string $scope, ?int $storeId = null): array
    {
        $root = self::searchInGroup($scope) . '/';
        return array_values(array_filter(SearchFields::GROUPS, fn(string $g): bool => $this->flag($root . $g, $storeId)));
    }

    /** Whether the search also matches the beginning of words ("lumin" finds "Luminous"). */
    public function useWordStart(string $scope, ?int $storeId = null): bool
    {
        return $this->flag(self::searchInGroup($scope) . '/word_start', $storeId);
    }

    /** Whether the category names are searched on the Store View, by the suggestions or by the results page. */
    public function searchesCategoryNames(int $storeId): bool
    {
        return in_array('categories', $this->getSearchGroups(self::SCOPE_SUGGEST, $storeId), true)
            || in_array('categories', $this->getSearchGroups(self::SCOPE_RESULTS, $storeId), true);
    }

    /** The config group of the "Search in" settings of a scope. */
    public static function searchInGroup(string $scope): string
    {
        return $scope === self::SCOPE_SUGGEST ? 'search_suggest' : 'search_results';
    }

    public function showImage(?int $storeId = null): bool
    {
        return $this->flag('suggest/show_image', $storeId);
    }

    public function getImageSize(?int $storeId = null): int
    {
        $size = (int)$this->value('suggest/image_size', $storeId);
        return in_array($size, self::IMAGE_SIZES, true) ? $size : 56;
    }

    public function showPrice(?int $storeId = null): bool
    {
        return $this->flag('price/show', $storeId);
    }

    /** @return string 'box' (the product price) or 'unit' (price divided by the quantity per box) */
    public function getPriceUnit(?int $storeId = null): string
    {
        return $this->value('price/unit', $storeId) === 'unit' ? 'unit' : 'box';
    }

    public function getQtyAttribute(?int $storeId = null): string
    {
        return trim((string)$this->value('price/qty_attribute', $storeId));
    }

    public function getUnitLabel(?int $storeId = null): string
    {
        return (string)$this->value('price/unit_label', $storeId);
    }

    public function showBlog(?int $storeId = null): bool
    {
        return $this->flag('blog/enabled', $storeId);
    }

    /** @param string $scope self::SCOPE_SUGGEST or self::SCOPE_RESULTS */
    public function getRestriction(string $scope, ?int $storeId = null): Restriction
    {
        if (!in_array($scope, [self::SCOPE_SUGGEST, self::SCOPE_RESULTS], true)) {
            throw new \InvalidArgumentException('Unknown restriction scope: ' . $scope);
        }
        $group = 'restrict_' . $scope;
        $mode = (string)$this->value($group . '/mode', $storeId);
        $optionIds = Restriction::parseIds($this->value($group . '/option_ids', $storeId));
        $categoryIds = Restriction::parseIds($this->value($group . '/category_ids', $storeId));
        if ($mode === Restriction::MODE_ATTRIBUTE) {
            $codes = $this->resolver->getAttributeCodes($optionIds);
            return new Restriction($mode, $optionIds, [], count($codes) === 1 ? $codes[0] : null);
        }
        if ($mode === Restriction::MODE_CATEGORY) {
            return new Restriction($mode, [], $categoryIds);
        }
        return new Restriction();
    }

    /** @return mixed */
    private function value(string $path, ?int $storeId)
    {
        return $this->scopeConfig->getValue(self::ROOT . $path, ScopeInterface::SCOPE_STORE, $storeId);
    }

    private function flag(string $path, ?int $storeId): bool
    {
        return $this->scopeConfig->isSetFlag(self::ROOT . $path, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /** Integer setting clamped to [min, max]; empty or non-numeric falls back to the default. */
    private function int(string $path, int $default, int $min, int $max, ?int $storeId): int
    {
        $value = $this->value($path, $storeId);
        return is_numeric($value) ? max($min, min($max, (int)$value)) : $default;
    }
}
