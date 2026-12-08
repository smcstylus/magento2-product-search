<?php
/**
 * Product Search - Model/Config/Backend/SearchIn.php.
 *
 * @author    Mihai Calin SIMION <simion.mihai.calin@gmail.com> | https://www.smcstylus.com/
 * @copyright Copyright (c) 2026 Mihai Calin SIMION
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-product-search
 */
declare(strict_types=1);
namespace SMCstylus\ProductSearch\Model\Config\Backend;

use Magento\Framework\App\Config\Value;
use Magento\Framework\Exception\ValidatorException;
use SMCstylus\ProductSearch\Model\Search\SearchFields;

/**
 * Attached to the "Name" field of a "Search in" group. Refuses a group with every field switched off, which would
 * find nothing; the previous settings are kept.
 */
class SearchIn extends Value
{
    use SiblingValue;

    public function beforeSave()
    {
        $on = array_filter(SearchFields::GROUPS, fn(string $g): bool => (string)($g === 'name' ? $this->getValue() : $this->sibling($g)) === '1');
        if (!$on) {
            throw new ValidatorException(__('Switch on at least one field to search in. With every field off the search would find nothing.'));
        }
        return parent::beforeSave();
    }
}
