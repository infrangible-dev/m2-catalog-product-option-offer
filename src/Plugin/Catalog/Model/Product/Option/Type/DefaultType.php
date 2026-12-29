<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductOptionOffer\Plugin\Catalog\Model\Product\Option\Type;

use Infrangible\CatalogProductOptionOffer\Helper\Data;
use Magento\Catalog\Model\Product;
use Magento\Framework\DataObject;
use Magento\Framework\Exception\LocalizedException;

/**
 * Does not charge the options that an offer includes.
 */
class DefaultType
{
    /**
     * @param Data $helper
     */
    public function __construct(protected Data $helper)
    {
    }

    /**
     * Returns the price of the values that no offer includes.
     *
     * @param Product\Option\Type\DefaultType $subject
     * @param callable $proceed
     * @param mixed $optionValue
     * @param mixed $basePrice
     *
     * @return mixed
     * @throws LocalizedException
     */
    public function aroundGetOptionPrice(
        Product\Option\Type\DefaultType $subject,
        callable $proceed,
        mixed $optionValue,
        mixed $basePrice
    ): mixed {
        $itemOption = $subject->getData('configuration_item_option');
        $product = $itemOption instanceof DataObject ? $itemOption->getDataUsingMethod('product') : null;

        if (! $product instanceof Product) {
            return $proceed($optionValue, $basePrice);
        }

        $optionId = $subject->getOption()->getId();
        $optionId = is_numeric($optionId) ? (int)$optionId : 0;

        foreach ($this->helper->getAppliedOffers($product) as $offer) {
            $offerOptions = $this->helper->getOfferOptions($offer, $product);

            if (! array_key_exists($optionId, $offerOptions)) {
                continue;
            }

            $includedValues = $offerOptions[ $optionId ];

            if (! is_array($includedValues)) {
                return 0.0;
            }

            $optionValue = implode(',', array_diff($this->helper->getIds($optionValue), $includedValues));

            if ($optionValue === '') {
                return 0.0;
            }
        }

        return $proceed($optionValue, $basePrice);
    }
}
