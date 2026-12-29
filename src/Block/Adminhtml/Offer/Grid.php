<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductOptionOffer\Block\Adminhtml\Offer;

use Exception;
use Infrangible\CatalogProductOptionOffer\Block\Adminhtml\Widget\Grid\Column\Renderer\Options;
use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Framework\DataObject;

/**
 * The list of the offers.
 */
class Grid extends \Infrangible\BackendWidget\Block\Grid
{
    /**
     * The list shows all offers.
     *
     * @param AbstractDb $collection
     * @phpstan-param AbstractDb<DataObject> $collection
     *
     * @return void
     */
    // phpcs:ignore Magento2.CodeAnalysis.EmptyBlock -- all offers
    protected function prepareCollection(AbstractDb $collection): void
    {
    }

    /**
     * Adds the columns.
     *
     * @return void
     * @throws Exception
     */
    protected function prepareFields(): void
    {
        $this->addTextColumn('name', (string)__('Name'));
        $this->addProductNameColumn('product_id', (string)__('Product'));
        $this->addPriceColumn('price', (string)__('Price'));
        $this->addWebsiteNameColumn('website_id');
        $this->addYesNoColumn('active', (string)__('Active'));
        $this->addYesNoColumn('product_view', (string)__('Product View'));
        $this->addYesNoColumn('cart', (string)__('Cart'));
        $this->addTextColumnWithRenderer('options', (string)__('Options'), Options::class);
    }

    /**
     * Returns the columns that are hidden until the user shows them.
     *
     * @return string[]
     */
    protected function getHiddenFieldNames(): array
    {
        return ['product_view', 'cart'];
    }
}
