<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductOptionOffer\Controller\Adminhtml\Offer;

use Infrangible\CatalogProductOptionOffer\Traits\Offer;
use Magento\Framework\Model\AbstractModel;

/**
 * Saves an offer.
 */
class Save extends \Infrangible\BackendWidget\Controller\Backend\Object\Save
{
    use Offer;

    /**
     * Sets the selected options, which the form sends as keys of checkboxes.
     *
     * @param AbstractModel $object
     *
     * @return void
     */
    protected function beforeSave(AbstractModel $object): void
    {
        parent::beforeSave($object);

        $optionIds = $this->getRequest()->getParam('option_ids');
        $optionValueIds = $this->getRequest()->getParam('option_value_ids');

        $object->setData('option_ids', is_array($optionIds) ? array_keys($optionIds) : []);
        $object->setData(
            'option_value_ids',
            array_map(
                static fn (mixed $valueIds): array => is_array($valueIds) ? array_keys($valueIds) : [],
                is_array($optionValueIds) ? $optionValueIds : []
            )
        );
    }
}
