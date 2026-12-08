/**
 * Product Search - storefront RequireJS configuration: the native header search widget is wrapped by a mixin that
 * hands the field to this module's suggestions script (only when the module is on for the store view).
 *
 * @author    Mihai Calin SIMION <simion.mihai.calin@gmail.com> | https://www.smcstylus.com/
 * @copyright Copyright (c) 2026 Mihai Calin SIMION
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-product-search
 */
var config = {
    config: {
        mixins: {
            'Magento_Search/js/form-mini': {
                'SMCstylus_ProductSearch/js/form-mini-mixin': true
            }
        }
    }
};
