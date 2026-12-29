<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductOptionOffer\Observer;

use Infrangible\CatalogProductOptionOffer\Helper\Data;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\DataObject;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Quote\Model\Quote\Item;

/**
 * Saves the offers that were selected on the page of a bundle in the cart, and selects their options.
 */
class CatalogProductOptionCompositeQuoteItemBundleUpdateItem implements ObserverInterface
{
    /**
     * @param Data $helper
     */
    public function __construct(protected Data $helper)
    {
    }

    /**
     * Replaces the offers that the page shows. Other offers of the item stay.
     *
     * @param Observer $observer
     *
     * @return void
     * @throws LocalizedException
     */
    public function execute(Observer $observer): void
    {
        $request = $observer->getData('request');
        $item = $observer->getData('item');
        $cartDataObject = $observer->getData('cart_data');

        if (! $request instanceof RequestInterface || ! $item instanceof Item ||
            ! $cartDataObject instanceof DataObject) {

            return;
        }

        $product = $item->getProduct();

        $offers = $this->helper->getRequestedOffers($product, $request->getParam('offer')) + array_diff_key(
            $this->helper->getAppliedOffers($product),
            $this->helper->getProductOffers($product, 'product_view')
        );

        $itemId = $item->getId();
        $itemId = is_numeric($itemId) ? (int)$itemId : 0;

        $cartData = $cartDataObject->getData();
        $cartData = is_array($cartData) ? $cartData : [];

        $itemData = $cartData[ $itemId ] ?? [];
        $itemData = is_array($itemData) ? $itemData : [];

        $options = $itemData[ 'options' ] ?? [];
        $options = is_array($options) ? $options : [];

        $itemData[ 'options' ] = $this->helper->getOfferSelection($product, $offers, $options, $item) + $options;
        $cartData[ $itemId ] = $itemData;

        $cartDataObject->setData($cartData);

        $this->helper->setItemOffers($item, $offers);
    }
}
