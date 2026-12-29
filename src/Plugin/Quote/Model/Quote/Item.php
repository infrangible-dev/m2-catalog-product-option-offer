<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductOptionOffer\Plugin\Quote\Model\Quote;

use Magento\Directory\Model\PriceCurrency;
use Magento\Tax\Helper\Data;
use Magento\Tax\Model\Calculation;

/**
 * Saves the prices of the offers in the cart item.
 */
class Item
{
    /**
     * @param Calculation $calculation
     * @param Data $taxHelper
     * @param PriceCurrency $priceCurrency
     */
    public function __construct(
        protected Calculation $calculation,
        protected Data $taxHelper,
        protected PriceCurrency $priceCurrency
    ) {
    }

    /**
     * Calculates the prices of the offers in the currencies of the store and of the cart.
     *
     * @param \Magento\Quote\Model\Quote\Item $subject
     * @param \Magento\Quote\Model\Quote\Item $result
     *
     * @return \Magento\Quote\Model\Quote\Item
     */
    public function afterCalcRowTotal(
        \Magento\Quote\Model\Quote\Item $subject,
        \Magento\Quote\Model\Quote\Item $result
    ): \Magento\Quote\Model\Quote\Item {
        $offersPrice = $subject->getProduct()->getData('offers_price');
        $offersPrice = is_numeric($offersPrice) ? (float)$offersPrice : 0.0;

        $taxRate = $offersPrice === 0.0 ? 0.0 : $this->getTaxRate($subject);
        $qty = (float)$subject->getTotalQty();

        $convertedPrice = $this->priceCurrency->convert($offersPrice, $subject->getStore());

        $this->setPrices($result, '', $convertedPrice, $qty, $taxRate);
        $this->setPrices($result, 'base_', $offersPrice, $qty, $taxRate);

        return $result;
    }

    /**
     * Returns the tax rate of the item.
     *
     * @param \Magento\Quote\Model\Quote\Item $item
     *
     * @return float
     */
    private function getTaxRate(\Magento\Quote\Model\Quote\Item $item): float
    {
        $quote = $item->getQuote();

        $customerId = $quote->getData('customer_id');

        $taxRateRequest = $this->calculation->getRateRequest(
            $quote->getShippingAddress(),
            $quote->getBillingAddress(),
            $quote->getCustomerTaxClassId(),
            $quote->getStoreId(),
            is_numeric($customerId) ? (int)$customerId : null
        );

        $taxRateRequest->setData('product_class_id', $item->getProduct()->getData('tax_class_id'));

        return (float)$this->calculation->getRate($taxRateRequest);
    }

    /**
     * Saves the price of one piece and of the row, each without and with tax.
     *
     * @param \Magento\Quote\Model\Quote\Item $item
     * @param string $prefix base_ for the currency of the store
     * @param float $price
     * @param float $qty
     * @param float $taxRate
     *
     * @return void
     */
    private function setPrices(
        \Magento\Quote\Model\Quote\Item $item,
        string $prefix,
        float $price,
        float $qty,
        float $taxRate
    ): void {
        $price = $this->priceCurrency->roundPrice($price);
        $includesTax = $this->taxHelper->priceIncludesTax();

        foreach (['' => $price, 'row_' => $this->priceCurrency->roundPrice($price * $qty)] as $rowPrefix => $amount) {
            $taxAmount = $this->calculation->calcTaxAmount($amount, $taxRate, $includesTax);

            $item->setData(
                $prefix . $rowPrefix . 'offers_price',
                $includesTax ? $this->priceCurrency->roundPrice($amount - $taxAmount) : $amount
            );
            $item->setData(
                $prefix . $rowPrefix . 'offers_price_incl_tax',
                $includesTax ? $amount : $this->priceCurrency->roundPrice($amount + $taxAmount)
            );
        }
    }
}
