<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductOptionOffer\Model\ResourceModel\Offer\Option;

use Infrangible\CatalogProductOptionOffer\Model\Offer\Option;
use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;

/**
 * The options of the offers.
 */
class Collection extends AbstractCollection
{
    /**
     * Sets the model and the resource model.
     *
     * @return void
     */
    protected function _construct(): void
    {
        $this->_init(Option::class, \Infrangible\CatalogProductOptionOffer\Model\ResourceModel\Offer\Option::class);
    }

    /**
     * Only returns the options of an offer.
     *
     * @param int $offerId
     *
     * @return void
     */
    public function addOfferFilter(int $offerId): void
    {
        $this->addFieldToFilter('offer_id', ['eq' => $offerId]);
    }
}
