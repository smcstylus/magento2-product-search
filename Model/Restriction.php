<?php
/**
 * Product Search - Model/Restriction.php.
 *
 * @author    Mihai Calin SIMION <simion.mihai.calin@gmail.com> | https://www.smcstylus.com/
 * @copyright Copyright (c) 2026 Mihai Calin SIMION
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-product-search
 */
declare(strict_types=1);
namespace SMCstylus\ProductSearch\Model;

/**
 * One restriction on the products a search may return (immutable).
 */
class Restriction
{
    public const MODE_NONE = 'none';
    public const MODE_ATTRIBUTE = 'attribute';
    public const MODE_CATEGORY = 'category';

    /**
     * @param int[] $optionIds   allowed attribute option ids (mode attribute)
     * @param int[] $categoryIds allowed category ids (mode category)
     */
    public function __construct(
        public readonly string $mode = self::MODE_NONE,
        public readonly array $optionIds = [],
        public readonly array $categoryIds = [],
        public readonly ?string $attributeCode = null
    ) {
    }

    /** True when the restriction filters anything: attribute mode needs values of one known attribute, category mode needs categories. */
    public function isActive(): bool
    {
        return ($this->mode === self::MODE_ATTRIBUTE && $this->optionIds !== [] && $this->attributeCode !== null)
            || ($this->mode === self::MODE_CATEGORY && $this->categoryIds !== []);
    }

    /** Name of the search-index field that holds the option ids of an attribute. */
    public static function fieldName(string $attributeCode): string
    {
        return 'smc_ps_attr_' . $attributeCode;
    }

    /**
     * Positive integers from a CSV string or an array (as the settings form posts them); order kept, duplicates dropped.
     *
     * @param mixed $raw
     * @return int[]
     */
    public static function parseIds($raw): array
    {
        $items = is_array($raw) ? $raw : explode(',', (string)$raw);
        $ids = [];
        foreach ($items as $item) {
            $id = (int)trim((string)$item);
            if ($id > 0 && !in_array($id, $ids, true)) {
                $ids[] = $id;
            }
        }
        return $ids;
    }
}
