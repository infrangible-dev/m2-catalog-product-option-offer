<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductOptionOffer\Model\ResourceModel\Offer;

use Infrangible\CatalogProductOptionOffer\Model\Offer;
use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;

/**
 * The offers.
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
        $this->_init(Offer::class, \Infrangible\CatalogProductOptionOffer\Model\ResourceModel\Offer::class);
    }

    /**
     * Only returns the offers of a product.
     *
     * @param int $productId
     *
     * @return void
     */
    public function addProductFilter(int $productId): void
    {
        $this->addFieldToFilter('product_id', ['eq' => $productId]);
    }

    /**
     * Only returns active offers.
     *
     * @return void
     */
    public function addActiveFilter(): void
    {
        $this->addFieldToFilter('active', ['eq' => 1]);
    }

    /**
     * Only returns the offers of a website and the ones of all websites.
     *
     * @param int $websiteId
     *
     * @return void
     */
    public function addWebsiteFilter(int $websiteId): void
    {
        $this->addFieldToFilter('website_id', ['in' => [0, $websiteId]]);
    }

    /**
     * Only returns the offers with the flag: product_view or cart.
     *
     * @param string $flag
     *
     * @return void
     */
    public function addFlagFilter(string $flag): void
    {
        $this->addFieldToFilter($flag, ['eq' => 1]);
    }
}
