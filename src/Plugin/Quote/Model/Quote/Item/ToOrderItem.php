<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductOptionOffer\Plugin\Quote\Model\Quote\Item;

use Magento\Framework\DataObject;
use Magento\Quote\Model\Quote\Item\AbstractItem;
use Magento\Sales\Api\Data\OrderItemInterface;

/**
 * Copies the prices of the offers to the order.
 */
class ToOrderItem
{
    /** @var string[] */
    private const COLUMNS = [
        'offers_price',
        'base_offers_price',
        'row_offers_price',
        'base_row_offers_price',
        'offers_price_incl_tax',
        'base_offers_price_incl_tax',
        'row_offers_price_incl_tax',
        'base_row_offers_price_incl_tax'
    ];

    /**
     * Copies the prices of the cart item to the order item.
     *
     * @param \Magento\Quote\Model\Quote\Item\ToOrderItem $subject
     * @param OrderItemInterface $result
     * @param AbstractItem $item
     *
     * @return OrderItemInterface
     * @noinspection PhpUnusedParameterInspection
     */
    public function afterConvert(
        \Magento\Quote\Model\Quote\Item\ToOrderItem $subject,
        OrderItemInterface $result,
        AbstractItem $item
    ): OrderItemInterface {
        if ($result instanceof DataObject) {
            foreach (self::COLUMNS as $column) {
                $result->setData($column, $item->getData($column));
            }
        }

        return $result;
    }
}
