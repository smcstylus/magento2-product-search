<?php
/**
 * Product Search - Model/Config/Backend/SiblingValue.php.
 *
 * @author    Mihai Calin SIMION <simion.mihai.calin@gmail.com> | https://www.smcstylus.com/
 * @copyright Copyright (c) 2026 Mihai Calin SIMION
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-product-search
 */
declare(strict_types=1);
namespace SMCstylus\ProductSearch\Model\Config\Backend;

/**
 * For config value models that validate a field against the other fields of its group.
 */
trait SiblingValue
{
    /** The sibling field as posted; when the form did not post it (Use Default, or hidden by its dependency), the effective saved value. */
    private function sibling(string $field)
    {
        $posted = ((array)$this->getFieldsetData())[$field] ?? null;
        if ($posted !== null) {
            return $posted;
        }
        $path = 'smc_productsearch/' . $this->getData('group_id') . '/' . $field;
        return $this->getData('scope') === null
            ? ''
            : $this->_config->getValue($path, (string)$this->getData('scope'), $this->getData('scope_id'));
    }
}
