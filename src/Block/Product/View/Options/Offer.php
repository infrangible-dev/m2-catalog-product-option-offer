<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductOptionOffer\Block\Product\View\Options;

use FeWeDev\Base\Variables;
use Infrangible\CatalogProductOptionOffer\Helper\Data;
use Infrangible\CatalogProductOptionOffer\Model\Offer as OfferModel;
use Infrangible\Core\Helper\Registry;
use Magento\Catalog\Model\Product;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Framework\View\Element\Template;

/**
 * The offers on the product page.
 */
class Offer extends Template
{
    /**
     * @param Template\Context $context
     * @param Registry $registryHelper
     * @param Data $helper
     * @param \Magento\Catalog\Helper\Data $catalogHelper
     * @param Json $json
     * @param PriceCurrencyInterface $priceCurrency
     * @param Variables $variables
     * @param array $data
     * @phpstan-param array<string, mixed> $data
     */
    public function __construct(
        Template\Context $context,
        protected Registry $registryHelper,
        protected Data $helper,
        protected \Magento\Catalog\Helper\Data $catalogHelper,
        protected Json $json,
        protected PriceCurrencyInterface $priceCurrency,
        protected Variables $variables,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * Returns the product of the page.
     *
     * @return Product|null
     */
    protected function getProduct(): ?Product
    {
        $product = $this->registryHelper->registry('current_product');

        return $product instanceof Product ? $product : null;
    }

    /**
     * Returns the ID of the product.
     *
     * @return int
     */
    public function getProductId(): int
    {
        return $this->variables->intValue($this->getProduct()?->getId() ?? 0);
    }

    /**
     * Returns the offers of the product that are shown on its page.
     *
     * @return OfferModel[] offer ID => offer
     */
    public function getOffers(): array
    {
        $product = $this->getProduct();

        return $product ? $this->helper->getProductOffers($product, 'product_view') : [];
    }

    /**
     * Checks if the offer is selected, because the product in the cart is edited.
     *
     * @param OfferModel $offer
     *
     * @return bool
     */
    public function isSelected(OfferModel $offer): bool
    {
        $offerIds = $this->getProduct()?->getPreconfiguredValues()->getData('offer');

        return in_array((int)$offer->getText('id'), $this->helper->getIds($offerIds), true);
    }

    /**
     * Returns the price of the offer with tax as HTML.
     *
     * @param OfferModel $offer
     *
     * @return string
     */
    public function getFormattedPrice(OfferModel $offer): string
    {
        $product = $this->getProduct();

        return $this->priceCurrency->convertAndFormat($product ? $this->getOfferPrice($offer, $product, true) : 0.0);
    }

    /**
     * Returns the price of the offer in the base currency.
     *
     * @param OfferModel $offer
     * @param Product $product
     * @param bool $includingTax
     *
     * @return float
     */
    private function getOfferPrice(OfferModel $offer, Product $product, bool $includingTax): float
    {
        return $this->catalogHelper->getTaxPrice(
            $product,
            $offer->getPrice(),
            $includingTax,
            null,
            null,
            null,
            null,
            null,
            false
        );
    }

    /**
     * Returns the prices and options of the offers for the script of the page.
     *
     * @return string
     */
    public function getOfferConfig(): string
    {
        $product = $this->getProduct();

        $config = $product ? array_map(
            fn (OfferModel $offer): array => [
                'prices'  => [
                    'basePrice'  => ['amount' => $this->getOfferPrice($offer, $product, false)],
                    'finalPrice' => ['amount' => $this->getOfferPrice($offer, $product, true)]
                ],
                'options' => (object)$this->helper->getOfferOptions($offer, $product)
            ],
            $this->getOffers()
        ) : [];

        return (string)$this->json->serialize($config);
    }

    /**
     * Returns the names of the options and values that the offer includes.
     *
     * @param OfferModel $offer
     *
     * @return array
     * @phpstan-return array<int, array{label: string, value: string}>
     */
    public function getOfferOptionNames(OfferModel $offer): array
    {
        $product = $this->getProduct();

        return $product ? $this->helper->getOfferOptionNames($offer, $product) : [];
    }
}
