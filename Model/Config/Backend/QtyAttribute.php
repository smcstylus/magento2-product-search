<?php
/**
 * Product Search - Model/Config/Backend/QtyAttribute.php.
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

/**
 * Attached to the Price unit field. A price per unit of measure needs the attribute that holds the quantity per box.
 */
class QtyAttribute extends Value
{
    public function beforeSave()
    {
        if ((string)$this->getValue() === 'unit') {
            $posted = ((array)$this->getFieldsetData())['qty_attribute'] ?? null;
            $attribute = $posted ?? ($this->getData('scope') === null ? '' : $this->_config->getValue(
                'smc_productsearch/price/qty_attribute',
                (string)$this->getData('scope'),
                $this->getData('scope_id')
            ));
            if (trim((string)$attribute) === '') {
                throw new ValidatorException(__('Choose the product attribute that holds the quantity per box, or set the price unit to "Per box".'));
            }
        }
        return parent::beforeSave();
    }
}
