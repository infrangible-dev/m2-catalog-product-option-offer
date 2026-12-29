<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductOptionOffer\Test\Unit\Helper;

use FeWeDev\Base\Variables;
use Infrangible\CatalogProductOptionOffer\Helper\Data;
use Infrangible\CatalogProductOptionOffer\Model\Offer;
use Infrangible\CatalogProductOptionOffer\Model\ResourceModel\Offer\Collection;
use Infrangible\CatalogProductOptionOffer\Model\ResourceModel\Offer\CollectionFactory;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Product\Option;
use Magento\Catalog\Model\Product\Option\Value;
use Magento\Framework\DataObject;
use Magento\Framework\Event\ManagerInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Store\Model\Store;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * Tests which offers apply and what they include.
 */
#[AllowMockObjectsWithoutExpectations]
class DataTest extends TestCase
{
    /**
     * @var Collection
     * @phpstan-var Collection&MockObject
     */
    private Collection $collection;

    /** @var Data */
    private Data $helper;

    /**
     * Creates the helper with a collection of offers.
     *
     * @return void
     */
    protected function setUp(): void
    {
        $this->collection = $this->createMock(Collection::class);

        $collectionFactory = $this->createMock(CollectionFactory::class);
        $collectionFactory->method('create')->willReturn($this->collection);

        $this->helper = new Data(
            $collectionFactory,
            $this->createMock(ManagerInterface::class),
            new Variables(),
            new Json()
        );
    }

    /**
     * IDs are read from lists and texts, each one once.
     *
     * @return void
     */
    public function testGetIds(): void
    {
        self::assertSame([3, 5], $this->helper->getIds(['3', 5, '3', 'x', -1, ['7']]));
        self::assertSame([3, 5], $this->helper->getIds('3,5'));
        self::assertSame([3], $this->helper->getIds(3));
        self::assertSame([], $this->helper->getIds(null));
    }

    /**
     * Only active offers of the product and its website are loaded.
     *
     * @return void
     */
    public function testOffersAreFiltered(): void
    {
        $this->collection->expects(self::once())->method('addProductFilter')->with(10);
        $this->collection->expects(self::once())->method('addActiveFilter');
        $this->collection->expects(self::once())->method('addWebsiteFilter')->with(2);
        $this->collection->expects(self::once())->method('addFlagFilter')->with('cart');
        $this->collection->method('getItems')->willReturn([]);

        self::assertSame([], $this->helper->getProductOffers($this->getProduct(), 'cart'));
    }

    /**
     * An offer that is not valid for the product can not be booked.
     *
     * @return void
     * @throws LocalizedException
     */
    public function testUnknownOfferIsRejected(): void
    {
        $this->collection->method('getItems')->willReturn([$this->getOffer(1, [[1, 11]])]);

        self::assertSame([1], array_keys($this->helper->getRequestedOffers($this->getProduct(), ['1', '1'])));

        $this->expectException(LocalizedException::class);

        $this->helper->getRequestedOffers($this->getProduct(), [1, 2]);
    }

    /**
     * An offer only applies if its values are selected.
     *
     * @return void
     */
    public function testAppliedOffersNeedTheirValues(): void
    {
        $this->collection->method('getItems')->willReturn([$this->getOffer(1, [[1, 11], [2, 21], [2, 22]])]);

        $selected = ['offer_ids' => '1', 'option_ids' => '1,2', 'option_1' => '11', 'option_2' => '21,22,23'];

        self::assertCount(1, $this->helper->getAppliedOffers($this->getProduct($selected)));
        self::assertCount(0, $this->helper->getAppliedOffers($this->getProduct(['option_1' => '12'] + $selected)));
        self::assertCount(0, $this->helper->getAppliedOffers($this->getProduct(['option_2' => '21'] + $selected)));
        self::assertCount(0, $this->helper->getAppliedOffers($this->getProduct(['option_ids' => '2'] + $selected)));
        self::assertCount(0, $this->helper->getAppliedOffers($this->getProduct(['offer_ids' => ''] + $selected)));
    }

    /**
     * Values of the offers are selected, and the default value if the customer did not choose one.
     *
     * @return void
     * @throws LocalizedException
     */
    public function testGetOfferSelection(): void
    {
        $product = $this->getProduct();
        $offers = [$this->getOffer(1, [[2, 21]]), $this->getOffer(2, [[2, 22], [1, null]])];

        self::assertSame([2 => [21, 22], 1 => 12], $this->helper->getOfferSelection($product, $offers, []));
        self::assertSame([2 => [21, 22]], $this->helper->getOfferSelection($product, $offers, [1 => '11']));
    }

    /**
     * Two offers with different values of the same option can not be combined.
     *
     * @return void
     * @throws LocalizedException
     */
    public function testDifferentValuesAreRejected(): void
    {
        $this->expectException(LocalizedException::class);

        $this->helper->getOfferSelection(
            $this->getProduct(),
            [$this->getOffer(1, [[1, 11]]), $this->getOffer(2, [[1, 12]])],
            []
        );
    }

    /**
     * The names contain all included values.
     *
     * @return void
     */
    public function testGetOfferOptionNames(): void
    {
        self::assertSame(
            [['label' => 'Case', 'value' => 'Select any'], ['label' => 'Extras', 'value' => 'Value 21, Value 23']],
            $this->helper->getOfferOptionNames($this->getOffer(1, [[2, 21], [2, 23], [1, null]]), $this->getProduct())
        );
    }

    /**
     * Returns an offer with options.
     *
     * @param int $offerId
     * @param array $options
     * @phpstan-param array<int, array{int, int|null}> $options
     *
     * @return Offer
     */
    private function getOffer(int $offerId, array $options): Offer
    {
        $offerOptions = [];

        foreach ($options as [$optionId, $valueId]) {
            $offerOption = $this->createPartialMock(Offer\Option::class, []);
            $offerOption->setData(['option_id' => $optionId, 'option_value_id' => $valueId]);

            $offerOptions[] = $offerOption;
        }

        $offer = $this->createMock(Offer::class);
        $offer->method('getId')->willReturn($offerId);
        $offer->method('getOptions')->willReturn($offerOptions);

        return $offer;
    }

    /**
     * Returns a product with a drop-down (1) and checkboxes (2).
     *
     * @param array $customOptions
     * @phpstan-param array<string, string> $customOptions
     *
     * @return Product
     */
    private function getProduct(array $customOptions = []): Product
    {
        $options = [
            1 => $this->getOption('Case', Option::OPTION_TYPE_DROP_DOWN, [11, 12], 12),
            2 => $this->getOption('Extras', Option::OPTION_TYPE_CHECKBOX, [21, 22, 23])
        ];

        $store = $this->createMock(Store::class);
        $store->method('getWebsiteId')->willReturn(2);

        $product = $this->createMock(Product::class);
        $product->method('getId')->willReturn(10);
        $product->method('getStore')->willReturn($store);
        $product->method('isComposite')->willReturn(false);
        $product->method('getOptionById')->willReturnCallback(
            static fn (int $optionId): ?Option => $options[ $optionId ] ?? null
        );
        $product->method('getCustomOption')->willReturnCallback(
            static fn (string $code): ?DataObject => array_key_exists($code, $customOptions) ?
                new Product\Configuration\Item\Option(['value' => $customOptions[ $code ]]) : null
        );

        return $product;
    }

    /**
     * Returns an option with values.
     *
     * @param string $title
     * @param string $type
     * @param int[] $valueIds
     * @param int|null $defaultValueId
     *
     * @return Option
     */
    private function getOption(string $title, string $type, array $valueIds, ?int $defaultValueId = null): Option
    {
        $values = [];

        foreach ($valueIds as $valueId) {
            $value = $this->createMock(Value::class);
            $value->method('getOptionTypeId')->willReturn($valueId);
            $value->method('getTitle')->willReturn('Value ' . $valueId);
            $value->method('getData')->willReturn($valueId === $defaultValueId ? '1' : '0');

            $values[] = $value;
        }

        $option = $this->createMock(Option::class);
        $option->method('getTitle')->willReturn($title);
        $option->method('getType')->willReturn($type);
        $option->method('getValues')->willReturn($values);

        return $option;
    }
}
