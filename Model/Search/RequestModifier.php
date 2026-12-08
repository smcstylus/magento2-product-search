<?php
/**
 * Product Search - Model/Search/RequestModifier.php.
 *
 * @author    Mihai Calin SIMION <simion.mihai.calin@gmail.com> | https://www.smcstylus.com/
 * @copyright Copyright (c) 2026 Mihai Calin SIMION
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-product-search
 */
declare(strict_types=1);
namespace SMCstylus\ProductSearch\Model\Search;

use Magento\CatalogSearch\Model\Search\Request\ModifierInterface;
use SMCstylus\ProductSearch\Model\Restriction;
use SMCstylus\ProductSearch\Model\RestrictionAttributeResolver;

/**
 * Adds the module's optional clauses to the storefront search requests: one full-word and one word-start match per
 * "Search in" group (the name weighs ten times any other field), and the restriction filters. The native matches on
 * the whole searchable text move to their own placeholder. Every clause is a placeholder that stays unbound (and is
 * removed by Magento\Framework\Search\Request\Cleaner, which drops unbound match queries and term filters) until
 * Plugin\Search\BindPlaceholders binds it: the module's matches for a request the module applies to, the native ones
 * for any other search with a term. Also declares the suggestions request, a copy of the quick search without
 * aggregations.
 */
class RequestModifier implements ModifierInterface
{
    public const SUGGEST_REQUEST = 'smc_productsearch_suggest';
    public const TARGETS = [
        'quick_search_container',
        'advanced_search_container',
        'graphql_product_search',
        'graphql_product_search_with_aggregation',
    ];
    public const PLACEHOLDER_NATIVE = 'smc_ps_native';
    public const PLACEHOLDER_CATEGORIES = 'smc_ps_category_ids';
    private const NAME_BOOST = 19; // the builder adds the query boost (1): name 20, any other field 2

    public function __construct(
        private readonly RestrictionAttributeResolver $resolver,
        private readonly SearchFields $searchFields
    ) {
    }

    /** The placeholder of a group's full-word match. */
    public static function wordPlaceholder(string $group): string
    {
        return 'smc_ps_w_' . $group;
    }

    /** The placeholder of a group's word-start match. */
    public static function prefixPlaceholder(string $group): string
    {
        return 'smc_ps_p_' . $group;
    }

    /** @inheritdoc */
    public function modify(array $requests): array
    {
        if (isset($requests['quick_search_container'])) {
            $requests[self::SUGGEST_REQUEST] = $requests['quick_search_container'];
            $requests[self::SUGGEST_REQUEST]['aggregations'] = []; // the dropdown shows no filters
        }
        $codes = null;
        foreach (array_merge([self::SUGGEST_REQUEST], self::TARGETS) as $name) {
            if (!isset($requests[$name]['queries'][$requests[$name]['query'] ?? ''])) {
                continue;
            }
            $codes ??= $this->resolver->getUsedAttributeCodes();
            $requests[$name] = $this->addClauses($requests[$name], $codes);
        }
        return $requests;
    }

    /**
     * @param array $request
     * @param string[] $codes attribute codes used by a restriction
     * @return array
     */
    private function addClauses(array $request, array $codes): array
    {
        $root = $request['query'];
        if (($request['queries'][$root]['type'] ?? '') !== 'boolQuery') {
            return $request; // not a bool query at the root: leave the request as Magento made it
        }
        foreach ($request['queries'] as $name => $query) {
            if (($query['type'] ?? '') === 'matchQuery' && ($query['value'] ?? '') === '$search_term$') {
                $request['queries'][$name]['value'] = '$' . self::PLACEHOLDER_NATIVE . '$';
            }
        }
        foreach ($this->searchFields->all() as $group => $fields) {
            $boost = $group === 'name' ? self::NAME_BOOST : 1;
            $word = $prefix = [];
            foreach ($fields as $field) {
                $word[] = ['field' => $field, 'boost' => $boost];
                // ponytail: match_phrase_prefix expands to at most 50 terms, so a 1-2 letter prefix finds less than a full prefix query
                $prefix[] = ['field' => $field, 'boost' => $boost, 'matchCondition' => 'match_phrase_prefix']
                    + ($field === 'sku' ? [] : ['analyzer' => 'prefix_search']); // sku keeps its own analyzer, as natively
            }
            foreach ([self::wordPlaceholder($group) => $word, self::prefixPlaceholder($group) => $prefix] as $name => $match) {
                $request['queries'][$name] = ['name' => $name, 'type' => 'matchQuery', 'value' => '$' . $name . '$', 'match' => $match];
                $request['queries'][$root]['queryReference'][] = ['clause' => 'should', 'ref' => $name];
            }
        }

        $terms = ['smc_ps_category' => ['category_ids', self::PLACEHOLDER_CATEGORIES]];
        foreach ($codes as $code) {
            $terms['smc_ps_attr_' . $code] = [Restriction::fieldName($code), Restriction::fieldName($code)];
        }
        foreach ($terms as $name => [$field, $placeholder]) {
            $request['filters'][$name . '_filter'] = [
                'name' => $name . '_filter',
                'type' => 'termFilter',
                'field' => $field,
                'value' => '$' . $placeholder . '$',
            ];
            $request['queries'][$name] = [
                'name' => $name,
                'type' => 'filteredQuery',
                'filterReference' => [['clause' => 'must', 'ref' => $name . '_filter']],
            ];
            $request['queries'][$root]['queryReference'][] = ['clause' => 'must', 'ref' => $name];
        }
        return $request;
    }
}
