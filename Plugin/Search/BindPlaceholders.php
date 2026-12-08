<?php
/**
 * Product Search - Plugin/Search/BindPlaceholders.php.
 *
 * @author    Mihai Calin SIMION <simion.mihai.calin@gmail.com> | https://www.smcstylus.com/
 * @copyright Copyright (c) 2026 Mihai Calin SIMION
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-product-search
 */
declare(strict_types=1);
namespace SMCstylus\ProductSearch\Plugin\Search;

use Magento\Framework\Api\Filter;
use Magento\Framework\Api\Search\FilterGroupBuilder;
use Magento\Framework\Api\Search\SearchCriteriaInterface;
use Magento\Framework\Api\FilterBuilder;
use Magento\Framework\Search\Search;
use Magento\Store\Model\StoreManagerInterface;
use SMCstylus\ProductSearch\Model\Config;
use SMCstylus\ProductSearch\Model\Restriction;
use SMCstylus\ProductSearch\Model\Search\RequestModifier;
use SMCstylus\ProductSearch\Model\Search\SearchFields;

/**
 * Binds the placeholders that Model\Search\RequestModifier added to a search request. For a request the module applies
 * to: the full-word and word-start matches of the "Search in" groups switched on, and the restriction. For any other
 * search with a term (module off, results page left native, the admin): the native matches, so it runs exactly as
 * without the module. A placeholder left unbound is removed by the request cleaner.
 */
class BindPlaceholders
{
    private const MIN_PREFIX = 2;

    public function __construct(
        private readonly Config $config,
        private readonly StoreManagerInterface $storeManager,
        private readonly FilterBuilder $filterBuilder,
        private readonly FilterGroupBuilder $groupBuilder,
        private readonly SearchFields $searchFields
    ) {
    }

    /**
     * @param Search $subject
     * @param SearchCriteriaInterface $criteria
     * @return array
     */
    public function beforeSearch(Search $subject, SearchCriteriaInterface $criteria): array
    {
        $name = (string)$criteria->getRequestName();
        $storeId = (int)$this->storeManager->getStore()->getId();
        if ($name === RequestModifier::SUGGEST_REQUEST) {
            $scope = Config::SCOPE_SUGGEST;
        } elseif ($storeId > 0 && in_array($name, RequestModifier::TARGETS, true) // store 0 is the admin: not touched
            && $this->config->isEnabled($storeId) && $this->config->applyToResults($storeId)
        ) {
            $scope = Config::SCOPE_RESULTS;
        } elseif (in_array($name, RequestModifier::TARGETS, true)) {
            $term = $this->term($criteria);
            return [$term === null ? $criteria : $this->withFilters($criteria, [RequestModifier::PLACEHOLDER_NATIVE => $term])];
        } else {
            return [$criteria];
        }

        $restriction = $this->config->getRestriction($scope, $storeId);
        $filters = [];
        $term = $this->term($criteria);
        // only the groups the request holds a clause for (a group whose attributes are not indexed has none)
        $groups = array_values(array_intersect($this->config->getSearchGroups($scope, $storeId), array_keys($this->searchFields->all())));
        if ($term !== null && !$groups) {
            $filters[RequestModifier::PLACEHOLDER_NATIVE] = $term; // nothing to search in (settings written outside the admin): native search
        } elseif ($term !== null) {
            $wordStart = $this->config->useWordStart($scope, $storeId) && mb_strlen($term) >= self::MIN_PREFIX;
            foreach ($groups as $group) {
                $filters[RequestModifier::wordPlaceholder($group)] = $term;
                if ($wordStart) {
                    $filters[RequestModifier::prefixPlaceholder($group)] = $term;
                }
            }
        }
        if ($restriction->isActive()) {
            if ($restriction->mode === Restriction::MODE_CATEGORY) {
                $filters[RequestModifier::PLACEHOLDER_CATEGORIES] = $restriction->categoryIds;
            } else {
                $filters[Restriction::fieldName((string)$restriction->attributeCode)] = $restriction->optionIds;
            }
        }
        return [$filters ? $this->withFilters($criteria, $filters) : $criteria];
    }

    /** A copy of the criteria with one filter group per placeholder (the caller may reuse its criteria for another search). */
    private function withFilters(SearchCriteriaInterface $criteria, array $filters): SearchCriteriaInterface
    {
        $criteria = clone $criteria;
        $groups = $criteria->getFilterGroups() ?? [];
        foreach ($filters as $field => $value) {
            $groups[] = $this->groupBuilder->setFilters([$this->filterBuilder->setField($field)->setValue($value)->create()])->create();
        }
        $criteria->setFilterGroups($groups);
        return $criteria;
    }

    /** The search term of the criteria, or null when there is none. */
    private function term(SearchCriteriaInterface $criteria): ?string
    {
        foreach ($criteria->getFilterGroups() ?? [] as $group) {
            foreach ($group->getFilters() as $filter) {
                /** @var Filter $filter */
                if ($filter->getField() === 'search_term') {
                    $term = trim((string)$filter->getValue());
                    return $term === '' ? null : $term;
                }
            }
        }
        return null;
    }
}
