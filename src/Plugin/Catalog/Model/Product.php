<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductOptionOffer\Plugin\Catalog\Model;

use Infrangible\CatalogProductOptionOffer\Helper\Data;
use Magento\Framework\DataObject;

/**
 * Selects the offers of the cart item when it is edited on the product page.
 */
class Product
{
    /**
     * @param Data $helper
     */
    public function __construct(protected Data $helper)
    {
    }

    /**
     * Adds the offers that are still valid to the preselected values of the product.
     *
     * @param \Magento\Catalog\Model\Product $subject
     * @param DataObject $result
     * @param DataObject $buyRequest
     *
     * @return DataObject
     */
    public function afterProcessBuyRequest(
        \Magento\Catalog\Model\Product $subject,
        DataObject $result,
        DataObject $buyRequest
    ): DataObject {
        $offers = $this->helper->getValidOffers($subject, $buyRequest->getData('offer'));

        if ($offers) {
            $result->setData('offer', array_keys($offers));
        }

        return $result;
    }
}
