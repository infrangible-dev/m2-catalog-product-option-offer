<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductOptionOffer\Block\Quote\Item\Bundle\Products;

use Infrangible\CatalogProductOptionOffer\Model\Offer as OfferModel;
use Magento\Quote\Model\Quote\Item;

/**
 * The offers on the page of a bundle in the cart.
 */
class Offer extends \Infrangible\CatalogProductOptionOffer\Block\Product\View\Options\Offer
{
    /**
     * Checks if the bundle in the cart has the offer.
     *
     * @param OfferModel $offer
     *
     * @return bool
     */
    public function isSelected(OfferModel $offer): bool
    {
        $item = $this->getItem();

        return $item !== null &&
            array_key_exists((int)$offer->getText('id'), $this->helper->getAppliedOffers($item->getProduct()));
    }

    /**
     * Returns the names of the options and values that the offer includes and the products of the bundle have.
     *
     * @param OfferModel $offer
     *
     * @return array
     * @phpstan-return array<int, array{label: string, value: string}>
     */
    public function getOfferOptionNames(OfferModel $offer): array
    {
        $product = $this->getProduct();

        return $product ? $this->helper->getOfferOptionNames($offer, $product, $this->getItem()) : [];
    }

    /**
     * Returns the item of the page.
     *
     * @return Item|null
     */
    private function getItem(): ?Item
    {
        $item = $this->registryHelper->registry('current_item');

        return $item instanceof Item ? $item : null;
    }
}
