<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductOptionOffer\Plugin\Checkout\Block\Cart\Item;

use Infrangible\CatalogProductOptionOffer\Block\Cart\Item\Offers;
use Infrangible\CatalogProductOptionOffer\Helper\Data;
use Infrangible\Core\Helper\Block;
use Magento\Quote\Model\Quote\Item\AbstractItem;

/**
 * Shows the offers of the items in the cart.
 */
class Renderer
{
    /**
     * @param Data $helper
     * @param Block $blockHelper
     */
    public function __construct(protected Data $helper, protected Block $blockHelper)
    {
    }

    /**
     * Removes the options that are shown with an offer from the options of the item.
     *
     * @param \Magento\Checkout\Block\Cart\Item\Renderer $subject
     * @param array $result
     * @phpstan-param array<int|string, mixed> $result
     *
     * @return array
     * @phpstan-return array<int|string, mixed>
     */
    public function afterGetOptionList(\Magento\Checkout\Block\Cart\Item\Renderer $subject, array $result): array
    {
        $product = $subject->getItem()->getProduct();

        foreach ($this->helper->getAppliedOffers($product) as $offer) {
            $offerOptions = $this->helper->getOfferOptions($offer, $product);

            foreach ($result as $key => $optionData) {
                $optionId = is_array($optionData) ? $optionData[ 'option_id' ] ?? null : null;

                if (is_numeric($optionId) && array_key_exists((int)$optionId, $offerOptions)) {
                    unset($result[ $key ]);
                }
            }
        }

        return $result;
    }

    /**
     * Adds the booked and the available offers to the actions of the item.
     *
     * @param \Magento\Checkout\Block\Cart\Item\Renderer $subject
     * @param string $result
     * @param AbstractItem $item
     *
     * @return string
     */
    public function afterGetActions(
        \Magento\Checkout\Block\Cart\Item\Renderer $subject,
        string $result,
        AbstractItem $item
    ): string {
        return $this->blockHelper->renderChildBlock(
            $subject,
            Offers::class,
            ['item' => $item, 'action_html' => $result]
        );
    }
}
