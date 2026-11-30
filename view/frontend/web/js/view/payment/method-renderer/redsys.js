define(
    [
        'jquery',
        'mage/translate',
        'Magento_Checkout/js/view/payment/default',
        'Magento_Checkout/js/model/payment/additional-validators',
        'Magento_Checkout/js/action/set-payment-information',
        'OAG_Redsys/js/action/get-redsys-payment-information',
        'Magento_Checkout/js/model/full-screen-loader',
        'OAG_Redsys/js/form-builder',
        'Magento_Customer/js/customer-data'
    ],
    function (
        $,
        $t,
        Component,
        additionalValidators,
        setPaymentInformationAction,
        getRedsysPaymentInformationAction,
        fullScreenLoader,
        formBuilder,
        customerData
    ) {
        'use strict';

        return Component.extend({
            defaults: {
                template: 'OAG_Redsys/payment/redsys'
            },
            redirectAfterPlaceOrder: false,

            /**
             * "Back" from the Redsys page can restore this page with the button still locked.
             * Only unlock when this method is the one selected.
             *
             * @returns {Object} Chainable.
             */
            initialize: function () {
                var self = this;

                this._super();
                $(window).on('pageshow', function (event) {
                    if (event.originalEvent && event.originalEvent.persisted &&
                        self.isChecked() === self.getCode()
                    ) {
                        self.unlockPlaceOrder(true);
                    }
                });

                return this;
            },

            /**
             * Hide the loader and allow the customer to place the order again.
             *
             * @param {Boolean} [forceStop]
             */
            unlockPlaceOrder: function (forceStop) {
                fullScreenLoader.stopLoader(forceStop);
                this.isPlaceOrderActionAllowed(true);
            },

            /**
             * @returns {String}
             */
            cardIcon: function () {
                return window.checkoutConfig.payment[this.getCode()].icon;
            },

            /**
             * Place the order and redirect to Redsys.
             *
             * After a successful submit the button stays locked: another click would
             * change the order id sent to Redsys.
             *
             * @param {Object} data
             * @param {jQuery.Event} event
             * @returns {Boolean}
             */
            placeOrder: function (data, event) {
                var self = this;

                if (event) {
                    event.preventDefault();
                }

                if (this.validate() &&
                    additionalValidators.validate() &&
                    this.isPlaceOrderActionAllowed() === true
                ) {
                    this.isPlaceOrderActionAllowed(false);
                    $.when(
                        setPaymentInformationAction(
                            this.messageContainer,
                            this.getData()
                        )
                    ).done(function () {
                        var deferred = $.Deferred();

                        fullScreenLoader.startLoader();
                        getRedsysPaymentInformationAction(deferred, self.messageContainer);
                        $.when(deferred).done(function (response) {
                            var fields;

                            // JSON.parse throws only when the response is 200 and the body is not JSON
                            try {
                                fields = JSON.parse(response);
                            } catch (e) {
                                self.messageContainer.addErrorMessage({
                                    message: $t('We are sorry, something was wrong with place order. Try again or select another payment method.')
                                });
                                self.unlockPlaceOrder();

                                return;
                            }

                            //Invalidate minicart cache
                            customerData.invalidate(['cart']);
                            //Create post form and redirect to redsys payment page
                            formBuilder.build(
                                {
                                    action: window.checkoutConfig.payment[self.getCode()].postUrl,
                                    fields: fields
                                }
                            ).submit();
                        }).fail(function () {
                            self.unlockPlaceOrder();
                        });
                    }).fail(function () {
                        self.isPlaceOrderActionAllowed(true);
                    });

                    return true;
                }

                return false;
            }
        });
    }
);
