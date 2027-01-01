# Infrangible Catalog Product Option Offer

Sells several custom options of a product together for one price, for example a "Comfort package" with a case and a
service. Customers book an offer with a checkbox on the product page or in the cart. The included options are then part of
the offer and are not charged individually.

## Offers

An offer consists of:

- Name and Description: shown in the shop
- Product: the product whose options are offered
- Price: the price of the offer in the base currency, for each piece of the product
- Website: the website of the offer, or all websites
- Active
- Product View: show the offer on the product page
- Cart: show the offer in the cart, for products that do not have it yet
- Options: what the offer includes, see below

The offers are managed under Infrangible > Product Option Offer > Manage. The options can be selected after the offer was
saved for the first time.

## Options

- **A value** of an option is selected and locked when the customer books the offer. For checkboxes and multiple selects,
  an offer can include several values.
- **Select any** lets the customer choose the value, which is then free. If no value is chosen, the default value or else
  the first one is used.
- **Options without values,** for example text fields, are free and filled in by the customer.

Offers can be combined, unless they include different values for the same option.

## In the cart

Offers in the cart are shown with their options and their price. They apply as long as they are valid: if an offer is
switched off, deleted or changed so that its values are no longer selected, the cart charges the options with their own
prices.

When an order is repeated, its offers are used again if they are still valid.

The prices of the offers are saved in the items of the cart and of the order, with and without tax, for one piece and for
the row, in the columns `offers_price`, `offers_price_incl_tax`, `row_offers_price` and `row_offers_price_incl_tax`, and
with the prefix `base_` in the base currency.

## Bundle products

With [Infrangible Catalog Product Option Composite](https://www.infrangible.dev/modules/catalog-product-option-composite),
the offers are also shown on the page for the options of a bundle in the cart. Options that are not available for the
products of the bundle are left out.

## Good to know

- Offers can be booked in the shop. The REST and GraphQL APIs and new orders in the admin have no field for them.
- The offers of an order are part of the prices of its items. The order shows the options, but not the names of the
  offers.

## Hyvä

For stores with a Hyvä theme, install
[Infrangible Catalog Product Option Offer Hyvä](https://www.infrangible.dev/modules/catalog-product-option-offer-hyva)
(`infrangible/m2-catalog-product-option-offer-hyva`) as well.

## Requirements

- Magento 2.4.6 to 2.4.9
- PHP 8.1 or newer

## Installation

```bash
composer require infrangible/m2-catalog-product-option-offer
bin/magento module:enable Infrangible_CatalogProductOptionOffer
bin/magento setup:upgrade
```

## License

Infrangible Catalog Product Option Offer is licensed under the MIT License - see the LICENSE file for details.
