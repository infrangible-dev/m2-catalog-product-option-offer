<?php /** @noinspection PhpDeprecationInspection the shop still uses the cart model */

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductOptionOffer\Plugin\Checkout\Model;

use FeWeDev\Base\Variables;
use Infrangible\CatalogProductOptionOffer\Helper\Data;
use Infrangible\Core\Helper\Cart as CartHelper;
use Infrangible\Core\Helper\Product as ProductHelper;
use Magento\Catalog\Model\Product;
use Magento\Framework\DataObject;
use Magento\Framework\Exception\LocalizedException;
use Magento\Quote\Model\Quote\Item;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Selects the options of the offers when a product is added to the cart or changed in the cart.
 */
class Cart
{
    /**
     * @param Data $helper
     * @param CartHelper $cartHelper
     * @param ProductHelper $productHelper
     * @param StoreManagerInterface $storeManager
     * @param Variables $variables
     */
    public function __construct(
        protected Data $helper,
        protected CartHelper $cartHelper,
        protected ProductHelper $productHelper,
        protected StoreManagerInterface $storeManager,
        protected Variables $variables
    ) {
    }

    /**
     * Selects the options of the offers when a product is added.
     *
     * @param \Magento\Checkout\Model\Cart $subject
     * @param mixed $productInfo product or its ID
     * @param mixed $requestInfo
     *
     * @return array
     * @phpstan-return array{mixed, mixed}
     * @throws LocalizedException
     * @noinspection PhpUnusedParameterInspection
     */
    public function beforeAddProduct(
        \Magento\Checkout\Model\Cart $subject,
        mixed $productInfo,
        mixed $requestInfo = null
    ): array {
        if (is_array($requestInfo) && ! empty($requestInfo[ 'offer' ])) {
            if (! $productInfo instanceof Product && is_numeric($productInfo)) {
                $productInfo = $this->productHelper->loadProduct(
                    (int)$productInfo,
                    $this->variables->intValue($this->storeManager->getStore()->getId())
                );
            }

            if ($productInfo instanceof Product) {
                $requestInfo[ 'options' ] = $this->getOptions(
                    $productInfo,
                    $requestInfo[ 'offer' ],
                    $requestInfo[ 'options' ] ?? []
                );
            }
        }

        return [$productInfo, $requestInfo];
    }

    /**
     * Selects the options of the offers when a product in the cart is edited on the product page.
     *
     * @param \Magento\Checkout\Model\Cart $subject
     * @param mixed $itemId
     * @param mixed $requestInfo
     * @param mixed $updatingParams
     *
     * @return array
     * @phpstan-return array{mixed, mixed, mixed}
     * @throws LocalizedException
     */
    public function beforeUpdateItem(
        \Magento\Checkout\Model\Cart $subject,
        mixed $itemId,
        mixed $requestInfo = null,
        mixed $updatingParams = null
    ): array {
        if ($requestInfo instanceof DataObject && ! empty($requestInfo->getData('offer'))) {
            $item = $subject->getQuote()->getItemById(is_numeric($itemId) ? (int)$itemId : 0);

            if ($item instanceof Item) {
                $requestInfo->setData(
                    'options',
                    $this->getOptions(
                        $item->getProduct(),
                        $requestInfo->getData('offer'),
                        $requestInfo->getData('options')
                    )
                );
            }
        }

        return [$itemId, $requestInfo, $updatingParams];
    }

    /**
     * Saves the offers of the request in the edited item, because Magento keeps the ones that were removed.
     *
     * @param \Magento\Checkout\Model\Cart $subject
     * @param mixed $result
     * @param mixed $itemId
     * @param mixed $requestInfo
     *
     * @return mixed
     * @throws LocalizedException
     * @noinspection PhpUnusedParameterInspection
     */
    public function afterUpdateItem(
        \Magento\Checkout\Model\Cart $subject,
        mixed $result,
        mixed $itemId,
        mixed $requestInfo = null
    ): mixed {
        if ($result instanceof Item && $result->getOptionByCode(Data::OPTION_OFFER_IDS) !== null) {
            $offerIds = $requestInfo instanceof DataObject ? $requestInfo->getData('offer') : null;

            $this->helper->setItemOffers($result, $this->helper->getValidOffers($result->getProduct(), $offerIds));
        }

        return $result;
    }

    /**
     * Returns the selected options together with the ones of the offers.
     *
     * @param Product $product
     * @param mixed $offerIds
     * @param mixed $options
     *
     * @return array
     * @phpstan-return array<int|string, mixed>
     * @throws LocalizedException
     */
    private function getOptions(Product $product, mixed $offerIds, mixed $options): array
    {
        $options = is_array($options) ? $options : [];
        $offers = $this->helper->getRequestedOffers($product, $offerIds);

        return $this->helper->getOfferSelection($product, $offers, $options) + $options;
    }

    /**
     * Adds the offers that were selected in the cart to the items.
     *
     * @param \Magento\Checkout\Model\Cart $subject
     * @param \Magento\Checkout\Model\Cart $result
     * @param array $data item ID => data of the item
     * @phpstan-param array<int|string, mixed> $data
     *
     * @return \Magento\Checkout\Model\Cart
     * @throws LocalizedException
     */
    public function afterUpdateItems(
        \Magento\Checkout\Model\Cart $subject,
        \Magento\Checkout\Model\Cart $result,
        array $data
    ): \Magento\Checkout\Model\Cart {
        foreach ($data as $itemId => $itemData) {
            $offerIds = is_array($itemData) ? $itemData[ 'offer' ] ?? null : null;
            $item = $offerIds ? $subject->getQuote()->getItemById((int)$itemId) : null;

            if (! $item instanceof Item || $item->isDeleted()) {
                continue;
            }

            $product = $item->getProduct();

            $offers = $this->helper->getAppliedOffers($product) +
                $this->helper->getRequestedOffers($product, $offerIds);

            $selection =
                $this->helper->getOfferSelection($product, $offers, $this->helper->getItemOptions($item), $item);

            $this->cartHelper->addItemCustomOptions($subject, [$itemId => ['options' => $selection]]);
            $this->helper->setItemOffers($item, $offers);
        }

        return $result;
    }
}
