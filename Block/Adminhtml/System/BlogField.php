<?php
/**
 * Product Search - Block/Adminhtml/System/BlogField.php.
 *
 * @author    Mihai Calin SIMION <simion.mihai.calin@gmail.com> | https://www.smcstylus.com/
 * @copyright Copyright (c) 2026 Mihai Calin SIMION
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-product-search
 */
declare(strict_types=1);
namespace SMCstylus\ProductSearch\Block\Adminhtml\System;

use Magento\Backend\Block\Template\Context;
use Magento\Config\Block\System\Config\Form\Field;
use Magento\Framework\Data\Form\Element\AbstractElement;
use Magento\Framework\Module\Manager;

/**
 * "Show blog posts" field: shown disabled, with a note, while the blog module is not enabled.
 */
class BlogField extends Field
{
    public function __construct(Context $context, private readonly Manager $moduleManager, array $data = [])
    {
        parent::__construct($context, $data);
    }

    public function render(AbstractElement $element)
    {
        if (!$this->moduleManager->isEnabled('SMCstylus_Blog')) {
            $element->setDisabled(true)->setComment((string)__('Requires Blog on Steroids (SMCstylus_Blog) enabled'));
        }
        return parent::render($element);
    }
}
