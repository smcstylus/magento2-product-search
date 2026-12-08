<?php
/**
 * Product Search - Model/Suggest/PriceCalculator.php.
 *
 * @author    Mihai Calin SIMION <simion.mihai.calin@gmail.com> | https://www.smcstylus.com/
 * @copyright Copyright (c) 2026 Mihai Calin SIMION
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-product-search
 */
declare(strict_types=1);
namespace SMCstylus\ProductSearch\Model\Suggest;

/**
 * Price per unit of measure: the price divided by the quantity per box, as the product cards do.
 */
class PriceCalculator
{
    /** The quantity per box as a positive number (a comma is accepted as decimal separator), or null. */
    public static function quantity(mixed $qtyRaw): ?float
    {
        if (!is_scalar($qtyRaw)) {
            return null;
        }
        $qty = (float)str_replace(',', '.', (string)$qtyRaw); // same cast as the card: "abc" is 0
        return $qty > 0 ? $qty : null;
    }

    /** The price divided by the quantity per box, rounded to 2 decimals; null when the quantity is not usable. */
    public static function perUnit(float $price, mixed $qtyRaw): ?float
    {
        $qty = self::quantity($qtyRaw);
        return $qty === null ? null : round($price / $qty, 2);
    }
}
