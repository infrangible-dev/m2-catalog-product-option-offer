<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductOptionOffer\Block\Adminhtml\Widget\Grid\Column\Renderer;

use Infrangible\CatalogProductOptionOffer\Helper\Data;
use Infrangible\CatalogProductOptionOffer\Model\Offer;
use Infrangible\Core\Helper\Product;
use Magento\Backend\Block\Context;
use Magento\Backend\Block\Widget\Grid\Column\Renderer\AbstractRenderer;
use Magento\Framework\DataObject;

/**
 * Shows the options that an offer includes in the list of the offers.
 */
class Options extends AbstractRenderer
{
    /**
     * @param Context $context
     * @param Product $productHelper
     * @param Data $helper
     * @param array $data
     * @phpstan-param array<string, mixed> $data
     */
    public function __construct(
        Context $context,
        protected Product $productHelper,
        protected Data $helper,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * Returns one line for each option.
     *
     * @param DataObject $row
     *
     * @return string
     */
    public function render(DataObject $row): string
    {
        if (! $row instanceof Offer) {
            return '';
        }

        $product = $this->productHelper->loadProduct((int)$row->getText('product_id'));

        return implode(
            '<br>',
            array_map(
                fn (array $optionName): string => $this->_escaper->escapeHtml(
                    implode(': ', array_filter($optionName))
                ),
                $this->helper->getOfferOptionNames($row, $product)
            )
        );
    }
}
