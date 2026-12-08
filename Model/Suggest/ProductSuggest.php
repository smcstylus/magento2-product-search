<?php
/**
 * Product Search - Model/Suggest/ProductSuggest.php.
 *
 * @author    Mihai Calin SIMION <simion.mihai.calin@gmail.com> | https://www.smcstylus.com/
 * @copyright Copyright (c) 2026 Mihai Calin SIMION
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-product-search
 */
declare(strict_types=1);
namespace SMCstylus\ProductSearch\Model\Suggest;

use Magento\Catalog\Model\Config as CatalogConfig;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;
use Magento\Framework\Api\FilterBuilder;
use Magento\Framework\Api\Search\FilterGroupBuilder;
use Magento\Framework\Api\Search\SearchCriteriaFactory;
use Magento\Framework\Api\SortOrder;
use Magento\Framework\Api\SortOrderBuilder;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Module\Manager as ModuleManager;
use Magento\Framework\ObjectManagerInterface;
use Magento\Search\Api\SearchInterface;
use Magento\Store\Model\App\Emulation;
use Magento\Store\Model\ScopeInterface;
use SMCstylus\ProductSearch\Model\Config;
use SMCstylus\ProductSearch\Model\Search\RequestModifier;

/**
 * The products of the suggestions window. They come from the restricted suggestions search request, in its
 * relevance order (products that are out of stock last, when the store view's results page does that), and are loaded for the store view like a listing does, so prices follow the store view,
 * customer group, currency and tax display of the product cards.
 */
class ProductSuggest
{
    private const MAX_IDS = 1000;
    private const SORTABLE_BY_SALEABILITY = 'Magento\\InventoryCatalogApi\\Model\\SortableBySaleabilityInterface';

    public function __construct(
        private readonly SearchInterface $search,
        private readonly SearchCriteriaFactory $criteriaFactory,
        private readonly FilterBuilder $filterBuilder,
        private readonly FilterGroupBuilder $groupBuilder,
        private readonly SortOrderBuilder $sortOrderBuilder,
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly ModuleManager $moduleManager,
        private readonly ObjectManagerInterface $objectManager,
        private readonly CollectionFactory $collectionFactory,
        private readonly CatalogConfig $catalogConfig,
        private readonly Emulation $emulation,
        private readonly Config $config,
        private readonly ProductFormatter $formatter
    ) {
    }

    /**
     * @param int $page 1-based
     * @return array{items: array[], has_more: bool, identities: string[]}
     */
    public function page(string $term, int $storeId, int $page): array
    {
        $size = $this->config->getPageSize($storeId);
        $page = max(1, $page);
        $this->emulation->startEnvironmentEmulation($storeId, 'frontend');
        try {
            [$ids, $total] = $this->search($term, $size, $page - 1);
            $items = [];
            $identities = [];
            foreach ($this->load($ids, $storeId) as $product) {
                $items[] = $this->formatter->format($product, $storeId);
                $identities = array_merge($identities, $product->getIdentities());
            }
        } finally {
            $this->emulation->stopEnvironmentEmulation();
        }
        return ['items' => $items, 'has_more' => $total > $page * $size, 'identities' => array_values(array_unique($identities))];
    }

    /**
     * The whole ordered match set, for the linked-post lookup.
     *
     * @return int[]
     */
    public function allIds(string $term, int $storeId): array
    {
        $this->emulation->startEnvironmentEmulation($storeId, 'frontend');
        try {
            // ponytail: cap 1000 linked-post lookup; raise if catalogs grow
            return $this->search($term, self::MAX_IDS, 0)[0];
        } finally {
            $this->emulation->stopEnvironmentEmulation();
        }
    }

    /**
     * @param int $pageIndex 0-based, as the search API takes it
     * @return array{0: int[], 1: int} the ids in relevance order and the total hits
     */
    private function search(string $term, int $size, int $pageIndex): array
    {
        // groups built by hand: the criteria builder adds an empty sort order that breaks the engine request
        $group = fn($filter) => $this->groupBuilder->setFilters([$filter])->create();
        $criteria = $this->criteriaFactory->create();
        $criteria->setRequestName(RequestModifier::SUGGEST_REQUEST)->setCurrentPage($pageIndex)->setPageSize($size);
        $criteria->setFilterGroups([
            $group($this->filterBuilder->setField('search_term')->setValue($term)->create()),
            $group($this->filterBuilder->setField('visibility')->setValue([3, 4])->setConditionType('in')->create()),
        ]);
        if ($this->outOfStockLast()) {
            $criteria->setSortOrders([
                $this->sortOrderBuilder->setField('is_out_of_stock')->setDirection(SortOrder::SORT_DESC)->create(),
                $this->sortOrderBuilder->setField('relevance')->setDirection(SortOrder::SORT_DESC)->create(),
            ]);
        }
        $result = $this->search->search($criteria);
        $ids = [];
        foreach ($result->getItems() as $item) {
            $ids[] = (int)$item->getId();
        }
        return [$ids, (int)$result->getTotalCount()];
    }

    /**
     * Whether the results page puts the products that are out of stock after the others (Magento's own rule when
     * out-of-stock products are shown and the search engine can sort by saleability), so the suggestions follow it.
     */
    private function outOfStockLast(): bool
    {
        if (!$this->scopeConfig->isSetFlag('cataloginventory/options/show_out_of_stock', ScopeInterface::SCOPE_STORE)) {
            return false;
        }
        // The Inventory modules are optional and may be disabled while their classes are still in vendor/: a disabled
        // module declares no preference for the interface, and the ObjectManager would die with an Error.
        foreach (['Magento_InventoryCatalogApi', 'Magento_InventoryCatalog'] as $module) {
            if (!$this->moduleManager->isEnabled($module)) {
                return false;
            }
        }
        try {
            return (bool)$this->objectManager->get(self::SORTABLE_BY_SALEABILITY)->isSortableBySaleability();
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * @param int[] $ids
     * @return \Magento\Catalog\Model\Product[] in the order of $ids
     */
    private function load(array $ids, int $storeId): array
    {
        if (!$ids) {
            return [];
        }
        $attributes = array_merge($this->catalogConfig->getProductAttributes(), ['name', 'small_image', 'url_key', 'tax_class_id']);
        if (($qty = $this->config->getQtyAttribute($storeId)) !== '') {
            $attributes[] = $qty;
        }
        $collection = $this->collectionFactory->create();
        $collection->setStoreId($storeId)
            ->addIdFilter($ids)
            ->addAttributeToSelect(array_unique($attributes))
            ->addPriceData()
            ->addUrlRewrite();
        $byId = [];
        foreach ($collection as $product) {
            $byId[(int)$product->getId()] = $product;
        }
        return array_values(array_filter(array_map(static fn(int $id) => $byId[$id] ?? null, $ids)));
    }
}
