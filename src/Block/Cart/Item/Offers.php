<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductOptionOffer\Block\Cart\Item;

use Infrangible\CatalogProductOptionOffer\Helper\Data;
use Infrangible\CatalogProductOptionOffer\Model\Offer;
use Magento\Catalog\Helper\Product\Configuration;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Framework\View\Element\Template;
use Magento\Quote\Model\Quote\Item;

/**
 * The booked and the available offers of an item in the cart.
 */
class Offers extends Template
{
    /** @var string */
    protected $_template = 'Infrangible_CatalogProductOptionOffer::cart/item/offers.phtml';

    /**
     * @param Template\Context $context
     * @param Data $helper
     * @param Configuration $productConfigurationHelper
     * @param \Magento\Catalog\Helper\Data $catalogHelper
     * @param PriceCurrencyInterface $priceCurrency
     * @param array $data
     * @phpstan-param array<string, mixed> $data
     */
    public function __construct(
        Template\Context $context,
        protected Data $helper,
        protected Configuration $productConfigurationHelper,
        protected \Magento\Catalog\Helper\Data $catalogHelper,
        protected PriceCurrencyInterface $priceCurrency,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * Returns the item in the cart.
     *
     * @return Item|null
     */
    private function getItem(): ?Item
    {
        $item = $this->getData('item');

        return $item instanceof Item ? $item : null;
    }

    /**
     * Returns the ID of the item.
     *
     * @return int
     */
    public function getItemId(): int
    {
        $itemId = $this->getItem()?->getId();

        return is_numeric($itemId) ? (int)$itemId : 0;
    }

    /**
     * Returns the quantity of the item.
     *
     * @return float
     */
    public function getQty(): float
    {
        return (float)$this->getItem()?->getQty();
    }

    /**
     * Returns the offers that the item has.
     *
     * @return Offer[] offer ID => offer
     */
    public function getAppliedOffers(): array
    {
        $item = $this->getItem();

        return $item ? $this->helper->getAppliedOffers($item->getProduct()) : [];
    }

    /**
     * Returns the offers that can be added to the item in the cart.
     *
     * @return Offer[] offer ID => offer
     */
    public function getAvailableOffers(): array
    {
        $item = $this->getItem();

        return $item ? array_diff_key(
            $this->helper->getProductOffers($item->getProduct(), 'cart'),
            $this->getAppliedOffers()
        ) : [];
    }

    /**
     * Returns the price of the offer with tax as HTML.
     *
     * @param Offer $offer
     * @param float $qty
     *
     * @return string
     */
    public function getFormattedPrice(Offer $offer, float $qty = 1.0): string
    {
        $item = $this->getItem();
        $price = $item ? $this->catalogHelper->getTaxPrice($item->getProduct(), $offer->getPrice(), true) : 0.0;

        return $this->priceCurrency->convertAndFormat($price * $qty);
    }

    /**
     * Returns the names of the options and values that the offer includes.
     *
     * @param Offer $offer
     *
     * @return array
     * @phpstan-return array<int, array{label: string, value: string}>
     */
    public function getOfferOptionNames(Offer $offer): array
    {
        $item = $this->getItem();

        return $item ? $this->helper->getOfferOptionNames($offer, $item->getProduct(), $item) : [];
    }

    /**
     * Returns the names of the options of the offer with the selected values as HTML.
     *
     * @param Offer $offer
     *
     * @return array
     * @phpstan-return array<int, array{label: string, value: string}>
     */
    public function getSelectedOptionNames(Offer $offer): array
    {
        $item = $this->getItem();
        $optionNames = $item ? $this->helper->getSelectedOptionNames($offer, $item) : [];

        foreach ($optionNames as $key => $optionName) {
            $value = $this->productConfigurationHelper->getFormattedOptionValue($optionName);
            $value = $value[ 'full_view' ] ?? $value[ 'value' ] ?? '';

            $optionNames[ $key ][ 'value' ] = is_scalar($value) ? (string)$value : '';
        }

        return $optionNames;
    }
}
