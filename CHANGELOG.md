# Changelog

## 2.0.0

### Breaking changes

- Requires Magento 2.4.6 or newer and PHP 8.1 or newer. Older versions of Magento and PHP 7.1 to 8.0 are no longer
  supported; use version 1.x for these.
- Requires `infrangible/m2-backend-widget` 4.0, `infrangible/m2-core` 5.0 and `infrangible/m2-foundation` 3.0.
- Only active offers of the product in the website of the shop are shown and can be booked. Check the settings "Active"
  and "Website" of your offers before the update, because version 1 ignored them.
- An offer in the cart only applies as long as it is valid and its options are selected. If it is switched off, deleted
  or changed, the options are charged with their own prices.
- Two offers with different values for the same option can not be booked together.
- Text, date and file options of an offer are free and filled in by the customer.
- The methods of `Helper\Data`, the model and its collections changed, and the observer
  `CatalogProductOptionCompositeQuoteItemBundleUpdateItemSelection` was removed. Other code that uses them needs to be
  adjusted.

### Fixed

- Offers that were switched off or belong to another website were shown and could be booked.
- Offers of other products could be booked with a manipulated request, also ones with a negative price.
- An offer that was sent several times was charged several times, and an offer that was not sent as a list caused an
  error.
- The included options stayed free after an offer was deleted.
- An offer that was booked in the cart was charged, but its options were not added.
- The included values of checkboxes and multiple selects were charged, and other values were free.
- An offer could not be removed when the product was edited in the cart.
- On the product page, removing one of two offers unlocked and charged options of the other one.
- Offers were lost when an order was repeated in the admin.
- The names of offers were shown without escaping.
- The prices of order items were shown without the offers in the account of the customer and in emails.
- The labels of the checkboxes in the shop were not connected with them.
- `composer.json` did not require all used modules.

### Added

- Translations for 24 languages.
- Unit tests and checks for Magento 2.4.6 to 2.4.9.
