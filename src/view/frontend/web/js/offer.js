/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

define([
    'jquery',
    'priceBox'
], function ($) {
    'use strict';

    $.widget('mage.catalogProductOptionOffer', {
        options: {
            offerConfig: {},
            offerSelector: '.product-option-offer input[type="checkbox"]',
            priceHolderSelector: '.price-box'
        },

        /**
         * Updates the options and the price when an offer is selected or removed.
         */
        _create: function () {
            this.offers = $(this.options.offerSelector, this.element);
            this.offers.on('change', this.update.bind(this));
        },

        /**
         * Applies the offers that are already selected, because the product in the cart is edited.
         */
        _init: function () {
            this.update();
        },

        /**
         * Adds the prices of the selected offers and removes the prices of their options.
         */
        update: function () {
            const self = this,
                changes = {},
                included = {};

            this.offers.each(function () {
                const config = self.options.offerConfig[$(this).data('offer-id')];

                if (config && this.checked) {
                    $.each(config.options, function (optionId, value) {
                        included[optionId] = included[optionId] || value !== null;
                    });
                }

                changes[this.id] = config && this.checked ? config.prices : {};
            });

            $.each(this.getOptionIds(), function (index, optionId) {
                self.updateOption(optionId, included[optionId], changes);
            });

            $(this.options.priceHolderSelector).trigger('updatePrice', changes);
        },

        /**
         * Returns the IDs of all options that are part of an offer, each one once.
         *
         * @returns {String[]}
         */
        getOptionIds: function () {
            const optionIds = {};

            $.each(this.options.offerConfig, function (offerId, config) {
                $.extend(optionIds, config.options);
            });

            return Object.keys(optionIds);
        },

        /**
         * Locks an option with a value of an offer, and shows no price for options of an offer.
         *
         * @param {String} optionId
         * @param {Boolean|undefined} isLocked undefined if the option is not part of a selected offer
         * @param {Object} changes
         */
        updateOption: function (optionId, isLocked, changes) {
            const isIncluded = isLocked !== undefined;

            this.element.find('[name^="options[' + optionId + ']"]').each(function () {
                const field = $(this),
                    wasIncluded = field.attr('data-offer') === 'true';

                if (isIncluded) {
                    field.attr('data-offer', 'true').prop('disabled', isLocked);
                    $.each([].concat(field.val() || []), function (index, value) {
                        changes[field.prop('name') + '##' + value] = {};
                    });
                    changes[field.prop('name')] = {};
                } else if (wasIncluded) {
                    field.removeAttr('data-offer').prop('disabled', false).trigger('change');
                }
            });
        }
    });

    return $.mage.catalogProductOptionOffer;
});
