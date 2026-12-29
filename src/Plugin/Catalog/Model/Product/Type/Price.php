<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductOptionOffer\Plugin\Catalog\Model\Product\Type;

use Infrangible\CatalogProductOptionOffer\Helper\Data;
use Magento\Catalog\Model\Product;

/**
 * Adds the prices of the offers to the price of a product in the cart.
 */
class Price
{
    /**
     * @param Data $helper
     */
    public function __construct(protected Data $helper)
    {
    }

    /**
     * Adds the prices of the offers whose options are selected.
     *
     * @param Product\Type\Price $subject
     * @param mixed $result
     * @param mixed $qty
     * @param Product $product
     *
     * @return float
     * @noinspection PhpUnusedParameterInspection
     */
    public function afterGetFinalPrice(
        Product\Type\Price $subject,
        mixed $result,
        mixed $qty,
        Product $product
    ): float {
        $offersPrice = 0.0;

        foreach ($this->helper->getAppliedOffers($product) as $offer) {
            $offersPrice += $offer->getPrice();
        }

        $product->setData('offers_price', $offersPrice);

        $finalPrice = is_numeric($result) ? (float)$result : 0.0;

        if ($offersPrice !== 0.0) {
            $finalPrice = max(0.0, $finalPrice + $offersPrice);

            $product->setFinalPrice($finalPrice);
        }

        return $finalPrice;
    }
}
