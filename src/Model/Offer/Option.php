<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductOptionOffer\Model\Offer;

use Infrangible\CatalogProductOptionOffer\Model\ResourceModel;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Model\AbstractModel;

/**
 * An option that an offer includes, with a value or without one if the customer chooses it.
 */
class Option extends AbstractModel
{
    /**
     * Initializes the resource model.
     *
     * @return void
     * @throws LocalizedException
     */
    protected function _construct(): void
    {
        $this->_init(ResourceModel\Offer\Option::class);
    }

    /**
     * Sets the times of the creation and of the last change.
     *
     * @return AbstractModel
     */
    public function beforeSave(): AbstractModel
    {
        if ($this->isObjectNew()) {
            $this->setData('created_at', gmdate('Y-m-d H:i:s'));
        }

        $this->setData('updated_at', gmdate('Y-m-d H:i:s'));

        return parent::beforeSave();
    }
}
