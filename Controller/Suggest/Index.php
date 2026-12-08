<?php
/**
 * Product Search - Controller/Suggest/Index.php.
 *
 * @author    Mihai Calin SIMION <simion.mihai.calin@gmail.com> | https://www.smcstylus.com/
 * @copyright Copyright (c) 2026 Mihai Calin SIMION
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-product-search
 */
declare(strict_types=1);
namespace SMCstylus\ProductSearch\Controller\Suggest;

use Magento\Catalog\Model\Product;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Stdlib\StringUtils;
use Magento\PageCache\Model\Config as PageCacheConfig;
use Magento\Search\Model\Query;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use SMCstylus\ProductSearch\Model\Config;
use SMCstylus\ProductSearch\Model\SuggestionsCacheTag;
use SMCstylus\ProductSearch\Model\Suggest\PostSuggest;
use SMCstylus\ProductSearch\Model\Suggest\ProductSuggest;

/**
 * GET /smcproductsearch/suggest/index?q=<term>&type=products|posts&p=<n>: one page of suggestions as JSON
 * {"items": [...], "has_more": bool}. The answer is cacheable like a listing page (public headers, the product and
 * post cache tags plus the module-wide tag that a settings save purges, the same Http context vary) and starts no
 * session. "Load more" stops at the suggestion cap (the limit setting, at most the engine's 10,000-result window):
 * the page that reaches it is cut there and answers has_more false, a deeper page answers empty. The term is
 * cleaned and cut like the native search does it, and the search statistics are not touched.
 * An empty answer (no match, or the engine failed and Magento's adapter hid it) is kept only a few minutes, a
 * full one at most an hour.
 */
class Index implements HttpGetActionInterface
{
    private const BLOG_POST_TAG = 'smcstylus_blog_post'; // SMCstylus\Blog\Model\Post::CACHE_TAG, the blog is optional
    private const EMPTY_TTL = 300;
    private const MAX_TTL = 3600;

    public function __construct(
        private readonly RequestInterface $request,
        private readonly HttpResponse $response,
        private readonly JsonFactory $jsonFactory,
        private readonly StoreManagerInterface $storeManager,
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly StringUtils $string,
        private readonly PageCacheConfig $pageCacheConfig,
        private readonly Config $config,
        private readonly ProductSuggest $products,
        private readonly PostSuggest $posts
    ) {
    }

    public function execute(): Json
    {
        $storeId = (int)$this->storeManager->getStore()->getId();
        $term = $this->term($storeId);
        $posts = $this->request->getParam('type') === 'posts';
        $page = max(1, (int)$this->request->getParam('p'));

        $result = ['items' => [], 'has_more' => false, 'identities' => []];
        $size = $this->config->getPageSize($storeId);
        // a page may not reach past the engine's result window, so the cap stops at the last whole page inside it
        $cap = min($this->config->getSuggestionCap($storeId), intdiv(Config::MAX_RESULT_WINDOW, $size) * $size);
        $before = ($page - 1) * $size;
        if ($this->config->isEnabled($storeId) && $this->string->strlen($term) >= $this->config->getMinChars($storeId)
            && $before < $cap
        ) {
            $result = $posts ? $this->posts->page($term, $storeId, $page) : $this->products->page($term, $storeId, $page);
            // the page that reaches the cap is cut there and is the last one: no "Load more" after it
            $result['items'] = array_slice($result['items'], 0, $cap - $before);
            $result['has_more'] = $result['has_more'] && $before + count($result['items']) < $cap;
        }
        // The list tags let a change of a shown product or post purge the answer. They do not make a new product show
        // up: under Varnish a product save purges by its own identities, which carry cat_p only in the frontend area.
        // That is why an empty answer gets a short lifetime below.
        $tags = array_merge($result['identities'], [Product::CACHE_TAG, SuggestionsCacheTag::CACHE_TAG]);
        if ($this->posts->isAvailable($storeId)) {
            $tags[] = self::BLOG_POST_TAG;
        }

        $ttl = (int)$this->pageCacheConfig->getTtl();
        $this->response->setPublicHeaders($result['items'] ? min($ttl, self::MAX_TTL) : min($ttl, self::EMPTY_TTL));
        return $this->jsonFactory->create()
            ->setHeader('X-Magento-Tags', implode(',', array_unique($tags)), true)
            ->setData(['items' => $result['items'], 'has_more' => $result['has_more']]);
    }

    /** Trimmed, cleaned and cut to the maximum query length, as the native search does (Magento\Search\Model\QueryFactory). */
    private function term(int $storeId): string
    {
        $term = $this->request->getParam('q');
        if (!is_string($term)) {
            return '';
        }
        $term = $this->string->cleanString(trim($term));
        $max = $this->scopeConfig->getValue(Query::XML_PATH_MAX_QUERY_LENGTH, ScopeInterface::SCOPE_STORE, $storeId);
        return $max !== null && $max !== '' && $this->string->strlen($term) > (int)$max
            ? trim($this->string->substr($term, 0, (int)$max))
            : $term;
    }
}
