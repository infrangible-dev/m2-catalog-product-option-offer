<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductOptionOffer\Plugin\Weee\Block\Item\Price;

use Magento\Quote\Model\Quote\Item\AbstractItem;

/**
 * Shows the prices of the items in the cart without their offers, because the cart shows the offers separately.
 */
class Renderer
{
    /**
     * Returns the price of one piece with tax, without the offers.
     *
     * @param \Magento\Weee\Block\Item\Price\Renderer $subject
     * @param mixed $result
     *
     * @return float
     */
    public function afterGetUnitDisplayPriceInclTax(
        \Magento\Weee\Block\Item\Price\Renderer $subject,
        mixed $result
    ): float {
        return $this->getPriceWithoutOffers($subject, $result, 'offers_price_incl_tax');
    }

    /**
     * Returns the price of one piece without tax, without the offers.
     *
     * @param \Magento\Weee\Block\Item\Price\Renderer $subject
     * @param mixed $result
     *
     * @return float
     */
    public function afterGetUnitDisplayPriceExclTax(
        \Magento\Weee\Block\Item\Price\Renderer $subject,
        mixed $result
    ): float {
        return $this->getPriceWithoutOffers($subject, $result, 'offers_price');
    }

    /**
     * Returns the price of the row with tax, without the offers.
     *
     * @param \Magento\Weee\Block\Item\Price\Renderer $subject
     * @param mixed $result
     *
     * @return float
     */
    public function afterGetRowDisplayPriceInclTax(
        \Magento\Weee\Block\Item\Price\Renderer $subject,
        mixed $result
    ): float {
        return $this->getPriceWithoutOffers($subject, $result, 'row_offers_price_incl_tax');
    }

    /**
     * Returns the price of the row without tax, without the offers.
     *
     * @param \Magento\Weee\Block\Item\Price\Renderer $subject
     * @param mixed $result
     *
     * @return float
     */
    public function afterGetRowDisplayPriceExclTax(
        \Magento\Weee\Block\Item\Price\Renderer $subject,
        mixed $result
    ): float {
        return $this->getPriceWithoutOffers($subject, $result, 'row_offers_price');
    }

    /**
     * Subtracts the price of the offers. Orders do not show the offers, so their prices stay.
     *
     * @param \Magento\Weee\Block\Item\Price\Renderer $subject
     * @param mixed $price
     * @param string $column
     *
     * @return float
     */
    private function getPriceWithoutOffers(
        \Magento\Weee\Block\Item\Price\Renderer $subject,
        mixed $price,
        string $column
    ): float {
        $price = is_numeric($price) ? (float)$price : 0.0;
        $item = $subject->getItem();
        $offersPrice = $item instanceof AbstractItem ? $item->getData($column) : null;

        return is_numeric($offersPrice) ? $price - (float)$offersPrice : $price;
    }
}
