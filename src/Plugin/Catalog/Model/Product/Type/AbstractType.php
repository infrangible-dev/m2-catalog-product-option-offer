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
use Magento\Framework\DataObject;

/**
 * Saves the offers in the products that are added to the cart.
 */
class AbstractType
{
    /**
     * @param Data $helper
     */
    public function __construct(protected Data $helper)
    {
    }

    /**
     * Saves the offers of the request that are valid for the product. When an order is repeated, others are left out.
     *
     * @param Product\Type\AbstractType $subject
     * @param mixed $result
     * @param DataObject $buyRequest
     *
     * @return mixed
     * @noinspection PhpUnusedParameterInspection
     */
    public function afterPrepareForCartAdvanced(
        Product\Type\AbstractType $subject,
        mixed $result,
        DataObject $buyRequest
    ): mixed {
        $offerIds = $buyRequest->getData('offer');

        foreach (is_array($result) && $offerIds ? $result : [] as $product) {
            $offers = $product instanceof Product ? $this->helper->getValidOffers($product, $offerIds) : [];

            if ($offers) {
                $product->addCustomOption(Data::OPTION_OFFER_IDS, implode(',', array_keys($offers)));
            }
        }

        return $result;
    }
}
