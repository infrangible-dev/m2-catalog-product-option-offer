<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductOptionOffer\Model\ResourceModel\Offer;

use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

/**
 * The table with the options of the offers.
 */
class Option extends AbstractDb
{
    /**
     * Sets the table and its primary key.
     *
     * @return void
     */
    protected function _construct(): void
    {
        $this->_init('catalog_product_option_offer_option', 'id');
    }
}
