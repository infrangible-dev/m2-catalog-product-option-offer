<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductOptionOffer\Test\Unit\Plugin;

use Infrangible\CatalogProductOptionOffer\Helper\Data;
use Infrangible\CatalogProductOptionOffer\Model\Offer;
use Infrangible\CatalogProductOptionOffer\Plugin\Catalog\Model\Product\Option\Type\DefaultType;
use Infrangible\CatalogProductOptionOffer\Plugin\Catalog\Model\Product\Type\Price;
use Magento\Catalog\Model\Product;
use Magento\Framework\DataObject;
use Magento\Framework\Exception\LocalizedException;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\TestCase;

/**
 * Tests the prices of products with offers in the cart.
 */
#[AllowMockObjectsWithoutExpectations]
class PriceTest extends TestCase
{
    /**
     * The prices of the offers are added, and the price is never negative.
     *
     * @return void
     */
    public function testOffersAreAddedToTheFinalPrice(): void
    {
        self::assertSame(145.5, $this->getFinalPrice([40.0, 5.5]));
        self::assertSame(100.0, $this->getFinalPrice([]));
        self::assertSame(0.0, $this->getFinalPrice([-150.0]));
    }

    /**
     * Included values are free, other values are charged.
     *
     * @return void
     * @throws LocalizedException
     */
    public function testOnlyOtherValuesAreCharged(): void
    {
        self::assertSame('23', $this->getChargedValue([21, 22], '21,22,23'));
        self::assertNull($this->getChargedValue([21, 22], '21,22'));
        self::assertNull($this->getChargedValue(11, '11'));
        self::assertNull($this->getChargedValue(null, 'Text'));
    }

    /**
     * Returns the price of a product for 100 with the offers.
     *
     * @param float[] $offerPrices
     *
     * @return float
     */
    private function getFinalPrice(array $offerPrices): float
    {
        $offers = [];

        foreach ($offerPrices as $offerPrice) {
            $offer = $this->createMock(Offer::class);
            $offer->method('getPrice')->willReturn($offerPrice);

            $offers[] = $offer;
        }

        $helper = $this->createMock(Data::class);
        $helper->method('getAppliedOffers')->willReturn($offers);

        $plugin = new Price($helper);

        return $plugin->afterGetFinalPrice(
            $this->createMock(Product\Type\Price::class),
            100,
            1,
            $this->createMock(Product::class)
        );
    }

    /**
     * Returns the value whose price is charged.
     *
     * @param int|int[]|null $includedValue
     * @param string $selectedValue
     *
     * @return string|null null if nothing is charged
     * @throws LocalizedException
     */
    private function getChargedValue(array|int|null $includedValue, string $selectedValue): ?string
    {
        $option = $this->createMock(Product\Option::class);
        $option->method('getId')->willReturn(2);

        $optionType = $this->createMock(Product\Option\Type\DefaultType::class);
        $optionType->method('getOption')->willReturn($option);
        $optionType->method('getData')->willReturn(new DataObject(['product' => $this->createMock(Product::class)]));

        $helper = $this->createMock(Data::class);
        $helper->method('getAppliedOffers')->willReturn([$this->createMock(Offer::class)]);
        $helper->method('getOfferOptions')->willReturn([2 => $includedValue]);
        $helper->method('getIds')->willReturn(array_map('intval', explode(',', $selectedValue)));

        $chargedValue = null;

        $plugin = new DefaultType($helper);
        $plugin->aroundGetOptionPrice(
            $optionType,
            static function (string $optionValue) use (&$chargedValue): float {
                $chargedValue = $optionValue;

                return 1.0;
            },
            $selectedValue,
            100.0
        );

        return $chargedValue;
    }
}
