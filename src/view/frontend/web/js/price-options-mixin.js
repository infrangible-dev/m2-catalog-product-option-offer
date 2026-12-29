/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

define([
    'jquery'
], function ($) {
    'use strict';

    return function (priceOptions) {
        $.widget('mage.priceOptions', priceOptions, {
            /**
             * Does not add the price of options that are part of a selected offer.
             *
             * @param {jQuery.Event} event
             * @returns {*}
             */
            _onOptionChanged: function (event) {
                return $(event.target).attr('data-offer') === 'true' ? undefined : this._super(event);
            }
        });

        return $.mage.priceOptions;
    };
});
