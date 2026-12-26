define(
    [
        'uiComponent',
        'Magento_Checkout/js/model/payment/renderer-list'
    ],
    function (
        Component,
        rendererList
    ) {
        'use strict';

        var config = window.checkoutConfig.payment,
            component = 'OAG_Redsys/js/view/payment/method-renderer/redsys',
            methods = ['oag_redsys', 'oag_redsys_bizum'];

        methods.forEach(function (method) {
            if (config[method] && config[method].isActive) {
                rendererList.push({
                    type: method,
                    component: component
                });
            }
        });

        /** Add view logic here if needed */
        return Component.extend({});
    }
);
