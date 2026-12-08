<?php
/**
 * Product Search - Model/Suggest/PostSuggest.php.
 *
 * @author    Mihai Calin SIMION <simion.mihai.calin@gmail.com> | https://www.smcstylus.com/
 * @copyright Copyright (c) 2026 Mihai Calin SIMION
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-product-search
 */
declare(strict_types=1);
namespace SMCstylus\ProductSearch\Model\Suggest;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Module\Manager as ModuleManager;
use Magento\Framework\ObjectManagerInterface;
use Magento\Store\Model\App\Emulation;
use Magento\Store\Model\ScopeInterface;
use SMCstylus\ProductSearch\Model\Config;

/**
 * The blog posts of the suggestions window (SMCstylus_Blog, Blog on Steroids): first the posts linked to the
 * products the term matched, then the posts that mention the term in their title or text, each group newest first.
 *
 * The blog is an optional dependency: this module must compile and run without it. So no Blog class is injected
 * through the constructor. The Post model and the image helper come from the ObjectManager, and only after
 * isAvailable() says the module is enabled, so a missing class or table is never touched.
 */
class PostSuggest
{
    private const BLOG_MODULE = 'SMCstylus_Blog';
    private const BLOG_ENABLED = 'smcblog/general/enabled';

    public function __construct(
        private readonly ModuleManager $moduleManager,
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly ResourceConnection $resource,
        private readonly ObjectManagerInterface $objectManager,
        private readonly Emulation $emulation,
        private readonly Config $config,
        private readonly ProductSuggest $products
    ) {
    }

    /** True when the blog module is enabled, its own switch is on for the store view and this module's blog switch is on. */
    public function isAvailable(int $storeId): bool
    {
        return $this->moduleManager->isEnabled(self::BLOG_MODULE)
            && $this->scopeConfig->isSetFlag(self::BLOG_ENABLED, ScopeInterface::SCOPE_STORE, $storeId)
            && $this->config->showBlog($storeId);
    }

    /**
     * @param int $page 1-based
     * @return array{items: array[], has_more: bool, identities: string[]}
     */
    public function page(string $term, int $storeId, int $page): array
    {
        $empty = ['items' => [], 'has_more' => false, 'identities' => []];
        $term = trim($term);
        if ($term === '' || !$this->isAvailable($storeId)) {
            return $empty;
        }
        $size = $this->config->getPageSize($storeId);
        $page = max(1, $page);
        $ids = $this->orderedIds($term, $storeId);
        $pageIds = array_slice($ids, ($page - 1) * $size, $size);
        if (!$pageIds) {
            return $empty;
        }
        $items = [];
        $identities = [];
        $this->emulation->startEnvironmentEmulation($storeId, 'frontend');
        try {
            foreach ($this->load($pageIds) as $row) {
                $post = $this->objectManager->create(\SMCstylus\Blog\Model\Post::class)
                    ->setData($row)->setId((int)$row['post_id']);
                $items[] = [
                    'id' => (int)$row['post_id'],
                    'name' => (string)$row['name'],
                    'url' => (string)$post->getUrl($storeId),
                    'image' => $this->config->showImage($storeId) ? $this->image((string)$row['image'], $storeId) : null,
                ];
                $identities = array_merge($identities, $post->getIdentities());
            }
        } finally {
            $this->emulation->stopEnvironmentEmulation();
        }
        return ['items' => $items, 'has_more' => count($ids) > $page * $size, 'identities' => array_values(array_unique($identities))];
    }

    /**
     * The ids of the whole result: linked posts, then text matches, each newest first, no repeats.
     *
     * @return int[]
     */
    private function orderedIds(string $term, int $storeId): array
    {
        $connection = $this->resource->getConnection();
        $postTable = $this->resource->getTableName('smcstylus_blog_post');
        $visible = static fn() => $connection->select()->from(['p' => $postTable])
            ->where('p.enabled = 1')
            ->where('p.publish_date <= NOW()')
            ->where('p.trashed_at IS NULL')
            ->where('FIND_IN_SET(?, p.store_ids) OR FIND_IN_SET(0, p.store_ids)', $storeId)
            ->order(['p.publish_date DESC', 'p.post_id DESC']);

        $linked = [];
        if ($productIds = $this->products->allIds($term, $storeId)) {
            $select = $visible()->reset('columns')->columns('p.post_id')->distinct()
                ->join(['l' => $this->resource->getTableName('smcstylus_blog_post_product')], 'l.post_id = p.post_id', [])
                ->where('l.entity_id IN (?)', $productIds);
            $linked = array_map('intval', $connection->fetchCol($select));
        }

        // ponytail: LIKE + PHP strip_tags; a fulltext index if posts grow into thousands
        $like = '%' . addcslashes($term, '\\%_') . '%';
        $select = $visible()->reset('columns')->columns(['p.post_id', 'p.name', 'p.post_content'])
            ->where('p.name LIKE ? OR p.post_content LIKE ?', $like);
        $text = [];
        foreach ($connection->fetchAll($select) as $row) {
            if ($this->mentions($term, (string)$row['name']) || $this->mentions($term, (string)$row['post_content'])) {
                $text[] = (int)$row['post_id'];
            }
        }
        return array_values(array_unique(array_merge($linked, $text)));
    }

    /** True when the plain text of the HTML (tags removed, entities decoded) contains the term, ignoring case and accents. */
    private function mentions(string $term, string $html): bool
    {
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return str_contains($this->fold($text), $this->fold($term));
    }

    private function fold(string $value): string
    {
        static $transliterator = null;
        $transliterator ??= \Transliterator::create('Any-Latin; Latin-ASCII; Lower()') ?: false;
        return $transliterator ? (string)$transliterator->transliterate($value) : mb_strtolower($value);
    }

    /**
     * @param int[] $ids
     * @return array[] rows in the order of $ids
     */
    private function load(array $ids): array
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from($this->resource->getTableName('smcstylus_blog_post'), ['post_id', 'name', 'url_key', 'image', 'store_ids'])
            ->where('post_id IN (?)', $ids);
        $byId = [];
        foreach ($connection->fetchAll($select) as $row) {
            $byId[(int)$row['post_id']] = $row;
        }
        return array_values(array_filter(array_map(static fn(int $id) => $byId[$id] ?? null, $ids)));
    }

    /** @return ?array{src: string, srcset: string, size: int} null when the post has no picture file */
    private function image(string $image, int $storeId): ?array
    {
        $size = $this->config->getImageSize($storeId);
        $helper = $this->objectManager->get(\SMCstylus\Blog\Helper\Image::class);
        $src = $helper->resizeImage($image, $size . 'x' . $size);
        if ($src === '') {
            return null;
        }
        return ['src' => $src, 'srcset' => $src . ' 1x, ' . $helper->resizeImage($image, ($size * 2) . 'x' . ($size * 2)) . ' 2x', 'size' => $size];
    }
}
