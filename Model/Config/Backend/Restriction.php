<?php
/**
 * Product Search - Model/Config/Backend/Restriction.php.
 *
 * @author    Mihai Calin SIMION <simion.mihai.calin@gmail.com> | https://www.smcstylus.com/
 * @copyright Copyright (c) 2026 Mihai Calin SIMION
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-product-search
 */
declare(strict_types=1);
namespace SMCstylus\ProductSearch\Model\Config\Backend;

use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Config\Value;
use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Framework\Exception\ValidatorException;
use Magento\Framework\Model\Context;
use Magento\Framework\Model\ResourceModel\AbstractResource;
use Magento\Framework\Registry;
use SMCstylus\ProductSearch\Model\Restriction as RestrictionModel;
use SMCstylus\ProductSearch\Model\RestrictionAttributeResolver;

/**
 * Attached to a restriction's Mode field. Refuses a restriction that would hide every product (attribute mode with no
 * values, category mode with no categories) or that mixes values of two attributes; the previous settings are kept.
 */
class Restriction extends Value
{
    use SiblingValue;

    public function __construct(
        Context $context,
        Registry $registry,
        ScopeConfigInterface $config,
        TypeListInterface $cacheTypeList,
        private readonly RestrictionAttributeResolver $resolver,
        ?AbstractResource $resource = null,
        ?AbstractDb $resourceCollection = null,
        array $data = []
    ) {
        parent::__construct($context, $registry, $config, $cacheTypeList, $resource, $resourceCollection, $data);
    }

    public function beforeSave()
    {
        $mode = (string)$this->getValue();
        if ($mode === RestrictionModel::MODE_ATTRIBUTE) {
            $ids = RestrictionModel::parseIds($this->sibling('option_ids'));
            if (!$ids) {
                throw new ValidatorException(__('Choose at least one allowed value, or set the mode to "No restriction". A restriction without values would hide every product.'));
            }
            $codes = $this->resolver->getAttributeCodes($ids);
            if (count($codes) > 1) {
                throw new ValidatorException(__('All allowed values must belong to the same attribute. The values chosen belong to: %1.', implode(', ', $codes)));
            }
            if (!$codes) {
                throw new ValidatorException(__('The allowed values chosen do not exist any more. Choose them again.'));
            }
        } elseif ($mode === RestrictionModel::MODE_CATEGORY && !RestrictionModel::parseIds($this->sibling('category_ids'))) {
            throw new ValidatorException(__('Choose at least one allowed category, or set the mode to "No restriction". A restriction without categories would hide every product.'));
        }
        return parent::beforeSave();
    }
}
