<?php
/**
 * Product Search - Model/SuggestionsCacheTag.php.
 *
 * @author    Mihai Calin SIMION <simion.mihai.calin@gmail.com> | https://www.smcstylus.com/
 * @copyright Copyright (c) 2026 Mihai Calin SIMION
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-product-search
 */
declare(strict_types=1);
namespace SMCstylus\ProductSearch\Model;

use Magento\Framework\DataObject\IdentityInterface;

/**
 * The module-wide cache tag of every suggestions answer. Dispatched as the object of `clean_cache_by_tags` (the
 * event the built-in full page cache and Magento_CacheInvalidate's Varnish purge listen to), it empties every
 * cached answer at once; the settings save does that, since the answer depends on most settings.
 */
class SuggestionsCacheTag implements IdentityInterface
{
    public const CACHE_TAG = 'smc_ps';

    /** @inheritdoc */
    public function getIdentities(): array
    {
        return [self::CACHE_TAG];
    }
}
