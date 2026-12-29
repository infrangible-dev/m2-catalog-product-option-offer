<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductOptionOffer\Helper;

use FeWeDev\Base\Variables;
use Infrangible\CatalogProductOptionOffer\Model\Offer;
use Infrangible\CatalogProductOptionOffer\Model\ResourceModel\Offer\CollectionFactory;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Product\Option;
use Magento\Catalog\Model\Product\Option\Value;
use Magento\Framework\DataObject;
use Magento\Framework\Event\ManagerInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Quote\Model\Quote\Item;
use Magento\Quote\Model\Quote\Item\Option as ItemOption;

/**
 * Checks which offers are valid for a product and what they include.
 *
 * The selection of an offer is a list with the option IDs as keys. The value is the ID of the included value, a list of
 * IDs for options with several values, or null if the customer chooses the value.
 */
class Data
{
    /** @var string */
    public const OPTION_OFFER_IDS = 'offer_ids';

    /** @var string[] */
    private const CALCULATED_PRICES = [
        'calculation_price',
        'base_calculation_price',
        'tax_calculation_price',
        'base_tax_calculation_price'
    ];

    /**
     * @param CollectionFactory $offerCollectionFactory
     * @param ManagerInterface $eventManager
     * @param Variables $variables
     * @param Json $serializer
     */
    public function __construct(
        protected CollectionFactory $offerCollectionFactory,
        protected ManagerInterface $eventManager,
        protected Variables $variables,
        protected Json $serializer
    ) {
    }

    /**
     * Returns the IDs in a value of a request or of a cart item, each one once.
     *
     * @param mixed $value list of IDs or IDs separated by commas
     *
     * @return int[]
     */
    public function getIds(mixed $value): array
    {
        if (is_string($value) || is_int($value)) {
            $value = explode(',', (string)$value);
        }

        $ids = [];

        foreach (is_array($value) ? $value : [] as $id) {
            $id = is_numeric($id) ? (int)$id : 0;

            if ($id > 0) {
                $ids[ $id ] = $id;
            }
        }

        return array_values($ids);
    }

    /**
     * Returns the active offers of the product in the website of its store.
     *
     * @param Product $product
     * @param string|null $flag only offers with this field set: product_view or cart
     *
     * @return Offer[] offer ID => offer
     */
    public function getProductOffers(Product $product, ?string $flag = null): array
    {
        $productId = $this->getId($product->getId());

        if ($productId === 0) {
            return [];
        }

        $collection = $this->offerCollectionFactory->create();

        $collection->addProductFilter($productId);
        $collection->addActiveFilter();
        $collection->addWebsiteFilter($this->getId($product->getStore()->getWebsiteId()));

        if ($flag !== null) {
            $collection->addFlagFilter($flag);
        }

        $offers = [];

        foreach ($collection->getItems() as $offer) {
            if ($offer instanceof Offer) {
                $offers[ $this->getId($offer->getId()) ] = $offer;
            }
        }

        return $offers;
    }

    /**
     * Returns the offers with the IDs that are valid for the product.
     *
     * @param Product $product
     * @param mixed $value list of IDs or IDs separated by commas
     *
     * @return Offer[] offer ID => offer
     */
    public function getValidOffers(Product $product, mixed $value): array
    {
        $offerIds = $this->getIds($value);

        return $offerIds ? array_intersect_key($this->getProductOffers($product), array_flip($offerIds)) : [];
    }

    /**
     * Returns the offers with the IDs, and fails if one of them is not valid for the product.
     *
     * @param Product $product
     * @param mixed $value list of IDs or IDs separated by commas
     *
     * @return Offer[] offer ID => offer
     * @throws LocalizedException
     */
    public function getRequestedOffers(Product $product, mixed $value): array
    {
        $offers = $this->getValidOffers($product, $value);

        if (count($offers) !== count($this->getIds($value))) {
            throw new LocalizedException(__('The selected offer is no longer available.'));
        }

        return $offers;
    }

    /**
     * Returns the offers of the product in the cart whose included options are selected.
     *
     * Only these offers have a price, and only their options are free.
     *
     * @param Product $product
     *
     * @return Offer[] offer ID => offer
     */
    public function getAppliedOffers(Product $product): array
    {
        $offers = $this->getValidOffers($product, $this->getCustomOptionValue($product, self::OPTION_OFFER_IDS));

        return array_filter($offers, fn (Offer $offer): bool => $this->isSelected($offer, $product));
    }

    /**
     * Checks if the product has the values that the offer includes.
     *
     * Magento keeps the values of options that were removed while editing the item, only "option_ids" is up to date.
     *
     * The options of an offer can be restricted to products of a bundle, so they are not required for bundles.
     *
     * @param Offer $offer
     * @param Product $product
     *
     * @return bool
     */
    private function isSelected(Offer $offer, Product $product): bool
    {
        $selectedOptionIds = $this->getIds($this->getCustomOptionValue($product, 'option_ids'));

        foreach ($this->getOfferOptions($offer, $product) as $optionId => $includedValue) {
            if ($includedValue === null) {
                continue;
            }

            $selectedValue = $this->getCustomOptionValue($product, 'option_' . $optionId);

            if ($selectedValue === '' || ! in_array($optionId, $selectedOptionIds, true)) {
                if ($product->isComposite()) {
                    continue;
                }

                return false;
            }

            if (array_diff((array)$includedValue, $this->getIds($selectedValue))) {
                return false;
            }
        }

        return true;
    }

    /**
     * Returns the value of an option of the product in the cart.
     *
     * @param Product $product
     * @param string $code
     *
     * @return string empty if the option is not set
     */
    private function getCustomOptionValue(Product $product, string $code): string
    {
        $option = $product->getCustomOption($code);

        if ($option instanceof ItemOption && $option->isDeleted()) {
            return '';
        }

        $value = $option?->getValue();

        return is_scalar($value) ? (string)$value : '';
    }

    /**
     * Returns the selection of the offer: the options that it includes.
     *
     * @param Offer $offer
     * @param Product $product
     *
     * @return array
     * @phpstan-return array<int, int|int[]|null>
     */
    public function getOfferOptions(Offer $offer, Product $product): array
    {
        $offerOptions = [];

        foreach ($offer->getOptions() as $offerOption) {
            $optionId = $this->getId($offerOption->getData('option_id'));
            $option = $product->getOptionById($optionId);

            if (! $option instanceof Option) {
                continue;
            }

            $valueId = $this->getId($offerOption->getData('option_value_id'));

            if ($valueId === 0 || ! array_key_exists($valueId, $this->getOptionValues($option))) {
                $offerOptions[ $optionId ] ??= null;
            } elseif ($this->isMultiple($option)) {
                $offerOptions[ $optionId ] = [...(array)($offerOptions[ $optionId ] ?? []), $valueId];
            } else {
                $offerOptions[ $optionId ] = $valueId;
            }
        }

        return $offerOptions;
    }

    /**
     * Returns the values of the options that are part of the offers.
     *
     * If the customer chooses the value and did not, the default value or else the first one is used.
     *
     * @param Product $product
     * @param Offer[] $offers
     * @param array $selectedOptions option ID => selected value
     * @phpstan-param array<int|string, mixed> $selectedOptions
     * @param Item|null $item cart item, to leave out options that are not available for its products
     *
     * @return array
     * @phpstan-return array<int, int|int[]>
     * @throws LocalizedException
     */
    public function getOfferSelection(
        Product $product,
        array $offers,
        array $selectedOptions,
        ?Item $item = null
    ): array {
        $selection = [];
        $choices = [];

        foreach ($offers as $offer) {
            foreach ($this->getOfferOptions($offer, $product) as $optionId => $value) {
                $option = $product->getOptionById($optionId);

                if (! $option instanceof Option || ! $this->isOptionAvailable($option, $product, $item)) {
                    continue;
                }

                if ($value === null) {
                    $choices[ $optionId ] = $option;
                } elseif (is_array($value)) {
                    $value = [...(array)($selection[ $optionId ] ?? []), ...$value];
                    $selection[ $optionId ] = array_values(array_unique($value));
                } elseif (($selection[ $optionId ] ?? $value) !== $value) {
                    throw new LocalizedException(
                        __('The selected offers contain different values of "%1".', $option->getTitle())
                    );
                } else {
                    $selection[ $optionId ] = $value;
                }
            }
        }

        foreach ($choices as $optionId => $option) {
            if (! array_key_exists($optionId, $selection) && empty($selectedOptions[ $optionId ])) {
                $valueId = $this->getDefaultValueId($option);

                if ($valueId !== null) {
                    $selection[ $optionId ] = $this->isMultiple($option) ? [$valueId] : $valueId;
                }
            }
        }

        return $selection;
    }

    /**
     * Saves the offers in the cart item.
     *
     * @param Item $item
     * @param Offer[] $offers offer ID => offer
     *
     * @return void
     * @throws LocalizedException
     */
    public function setItemOffers(Item $item, array $offers): void
    {
        $offerIds = array_keys($offers);

        if ($offerIds) {
            $item->addOption(['code' => self::OPTION_OFFER_IDS, 'value' => implode(',', $offerIds)]);

            $offerOption = $item->getOptionByCode(self::OPTION_OFFER_IDS);

            if ($offerOption instanceof ItemOption) {
                $offerOption->setProduct($item->getProduct());
            }
        } else {
            $item->removeOption(self::OPTION_OFFER_IDS);
        }

        // Magento reuses these prices if the totals were already calculated in this request
        foreach (self::CALCULATED_PRICES as $fieldName) {
            $item->unsetData($fieldName);
        }

        $buyRequestOption = $item->getOptionByCode('info_buyRequest');

        if ($buyRequestOption instanceof ItemOption) {
            $buyRequest = $this->getItemRequest($item);
            $buyRequest[ 'offer' ] = $offerIds;

            $buyRequestOption->setData('value', (string)$this->serializer->serialize($buyRequest));
        }
    }

    /**
     * Returns the values of the options that the customer selected for the cart item.
     *
     * @param Item $item
     *
     * @return array
     * @phpstan-return array<int|string, mixed>
     */
    public function getItemOptions(Item $item): array
    {
        $options = $this->getItemRequest($item)[ 'options' ] ?? [];

        return is_array($options) ? $options : [];
    }

    /**
     * Returns the saved request of the cart item.
     *
     * @param Item $item
     *
     * @return array
     * @phpstan-return array<int|string, mixed>
     */
    private function getItemRequest(Item $item): array
    {
        $buyRequestOption = $item->getOptionByCode('info_buyRequest');
        $value = $buyRequestOption instanceof ItemOption ? $buyRequestOption->getValue() : null;
        $value = is_string($value) && $value !== '' ? $this->serializer->unserialize($value) : [];

        return is_array($value) ? $value : [];
    }

    /**
     * Returns the names of the options and values that the offer includes.
     *
     * @param Offer $offer
     * @param Product $product
     * @param Item|null $item cart item, to leave out options that are not available for its products
     *
     * @return array
     * @phpstan-return array<int, array{label: string, value: string}>
     */
    public function getOfferOptionNames(Offer $offer, Product $product, ?Item $item = null): array
    {
        $optionNames = [];

        foreach ($this->getOfferOptions($offer, $product) as $optionId => $value) {
            $option = $product->getOptionById($optionId);

            if (! $option instanceof Option || ! $this->isOptionAvailable($option, $product, $item)) {
                continue;
            }

            $values = $this->getOptionValues($option);

            if ($value === null) {
                $valueName = $values ? (string)__('Select any') : '';
            } else {
                $valueName = implode(
                    ', ',
                    array_map(
                        static fn (Value $optionValue): string => (string)$optionValue->getTitle(),
                        array_intersect_key($values, array_flip((array)$value))
                    )
                );
            }

            $optionNames[] = ['label' => (string)$option->getTitle(), 'value' => $valueName];
        }

        return $this->sortOptionNames($optionNames);
    }

    /**
     * Returns the names of the options of the offer with the values that are selected in the cart item.
     *
     * @param Offer $offer
     * @param Item $item
     *
     * @return array
     * @phpstan-return array<int, array{label: string, value: string}>
     */
    public function getSelectedOptionNames(Offer $offer, Item $item): array
    {
        $product = $item->getProduct();
        $optionNames = [];

        $optionIds = array_intersect(
            array_keys($this->getOfferOptions($offer, $product)),
            $this->getIds($this->getCustomOptionValue($product, 'option_ids'))
        );

        foreach ($optionIds as $optionId) {
            $option = $product->getOptionById($optionId);
            $itemOption = $item->getOptionByCode('option_' . $optionId);

            if (! $option instanceof Option || ! $itemOption instanceof ItemOption) {
                continue;
            }

            try {
                $group = $option->groupFactory($option->getType());

                $group->setOption($option);
                $group->setData('configuration_item', $item);
                $group->setData('configuration_item_option', $itemOption);

                $value = $itemOption->getValue();
                $value = $group->getFormattedOptionValue(is_scalar($value) ? (string)$value : '');
            } catch (LocalizedException) {
                continue;
            }

            $optionNames[] = [
                'label' => (string)$option->getTitle(),
                'value' => $value
            ];
        }

        return $this->sortOptionNames($optionNames);
    }

    /**
     * Sorts the names by option and value.
     *
     * @param array $optionNames
     * @phpstan-param array<int, array{label: string, value: string}> $optionNames
     *
     * @return array
     * @phpstan-return array<int, array{label: string, value: string}>
     */
    private function sortOptionNames(array $optionNames): array
    {
        usort(
            $optionNames,
            static fn (array $first, array $second): int => strcasecmp($first[ 'label' ], $second[ 'label' ]) ?:
                strcasecmp($first[ 'value' ], $second[ 'value' ])
        );

        return $optionNames;
    }

    /**
     * Checks if the option is available for the products of the cart item.
     *
     * Other modules can restrict options to products of a bundle with the event.
     *
     * @param Option $option
     * @param Product $product
     * @param Item|null $item
     *
     * @return bool
     */
    private function isOptionAvailable(Option $option, Product $product, ?Item $item): bool
    {
        if ($item === null || ! $product->isComposite()) {
            return true;
        }

        $result = new DataObject(['is_available' => true]);

        $this->eventManager->dispatch(
            'catalog_product_option_offer_composite_item_product_option_available',
            ['item' => $item, 'product' => $product, 'product_option' => $option, 'result' => $result]
        );

        return (bool)$result->getData('is_available');
    }

    /**
     * Returns the default value of the option, or else its first value.
     *
     * @param Option $option
     *
     * @return int|null null if the option has no values
     */
    private function getDefaultValueId(Option $option): ?int
    {
        $values = $this->getOptionValues($option);

        foreach ($values as $valueId => $value) {
            if ($value->getData('default')) {
                return $valueId;
            }
        }

        return array_key_first($values);
    }

    /**
     * Returns the values of the option.
     *
     * @param Option $option
     *
     * @return Value[] value ID => value
     * @phpstan-return array<int, Value>
     */
    private function getOptionValues(Option $option): array
    {
        $values = [];

        foreach ($option->getValues() ?? [] as $value) {
            if ($value instanceof Value) {
                $values[ $this->getId($value->getOptionTypeId()) ] = $value;
            }
        }

        return $values;
    }

    /**
     * Checks if several values of the option can be selected.
     *
     * @param Option $option
     *
     * @return bool
     */
    private function isMultiple(Option $option): bool
    {
        return in_array($option->getType(), [Option::OPTION_TYPE_CHECKBOX, Option::OPTION_TYPE_MULTIPLE], true);
    }

    /**
     * Returns the ID as number, 0 if it is not set.
     *
     * @param mixed $value
     *
     * @return int
     */
    private function getId(mixed $value): int
    {
        return $this->variables->intValue($value ?? 0);
    }
}
