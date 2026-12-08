<?php
/**
 * Product Search - Observer/ConfigChanged.php.
 *
 * @author    Mihai Calin SIMION <simion.mihai.calin@gmail.com> | https://www.smcstylus.com/
 * @copyright Copyright (c) 2026 Mihai Calin SIMION
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-product-search
 */
declare(strict_types=1);
namespace SMCstylus\ProductSearch\Observer;

use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Framework\Event\ManagerInterface as EventManager;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\FlagManager;
use Magento\Framework\Indexer\IndexerRegistry;
use Magento\Framework\Message\ManagerInterface;
use Magento\Store\Model\StoreManagerInterface;
use SMCstylus\ProductSearch\Model\Config;
use SMCstylus\ProductSearch\Model\RestrictionAttributeResolver;
use SMCstylus\ProductSearch\Model\SuggestionsCacheTag;

/**
 * After the settings are saved: asks for a search index rebuild when what the module adds to the index changed (the
 * restriction attributes, the Store Views that search the category names),
 * drops the config cache (the search request declarations are cached there), purges every cached suggestions answer
 * (they depend on most settings) and marks the full page cache invalid, because the settings that shape the search
 * box (minimum length, labels, image size) are in the HTML of every page. The page cache is not cleaned here: the
 * admin sees the standard notice and refreshes it when ready.
 */
class ConfigChanged implements ObserverInterface
{
    public const FLAG = 'smc_productsearch_indexed_attributes';

    public function __construct(
        private readonly RestrictionAttributeResolver $resolver,
        private readonly FlagManager $flags,
        private readonly IndexerRegistry $indexers,
        private readonly ManagerInterface $messageManager,
        private readonly TypeListInterface $cacheTypes,
        private readonly EventManager $events,
        private readonly SuggestionsCacheTag $answersTag,
        private readonly Config $config,
        private readonly StoreManagerInterface $storeManager
    ) {
    }

    /** What the module adds to the search index: the restriction attributes, and the Store Views that index the category names. */
    public function indexSignature(): string
    {
        $stores = array_filter(
            array_map(static fn($store): int => (int)$store->getId(), $this->storeManager->getStores()),
            fn(int $id): bool => $this->config->searchesCategoryNames($id)
        );
        sort($stores);
        return implode(',', $this->resolver->getUsedAttributeCodes()) . ($stores ? '|categories:' . implode(',', $stores) : '');
    }

    public function execute(Observer $observer): void
    {
        $this->cacheTypes->cleanType('config'); // the next reads see the saved values
        $used = $this->indexSignature();
        if ($used !== (string)$this->flags->getFlagData(self::FLAG)) {
            $this->indexers->get('catalogsearch_fulltext')->invalidate();
            $this->flags->saveFlag(self::FLAG, $used);
            $this->messageManager->addNoticeMessage(
                __('Search index must be rebuilt: the attributes used to restrict the search, or the Store Views that search the category names, changed. Reindex "Catalog Search" from the command line (bin/magento indexer:reindex catalogsearch_fulltext).')
            );
        }
        $this->events->dispatch('clean_cache_by_tags', ['object' => $this->answersTag]);
        $this->cacheTypes->invalidate('full_page');
    }
}
