# Magento 2 Redsys module
This module adds an integration to pay with the Redsys system (redirection mode): card and Bizum, as two payment methods in checkout.

Currently, we only accept "authorization" method (standard payment), but in the future we will implement others Redsys methods like "pre-authorization", refunds, etc.

If you want more information about Redsys system (redirection mode), you can click on the next [link](https://pagosonline.redsys.es/desarrolladores-inicio/documentacion-tipos-de-integracion/desarrolladores-redireccion/).

This module takes some ideas from [MagestioEcommerce/redsys-tpv](https://github.com/MagestioEcommerce/redsys-tpv) and [Redsys magento 2 module](https://pagosonline.redsys.es/desarrolladores-inicio/documentacion-tipos-de-integracion/modulos-pago/), but we add some changes to not create orders with pending payment status to adapt to our requeriments.

Also, you can check the official documentation in [Adobe page](https://developer.adobe.com/commerce/php/development/payments-integrations/)

## Technologies
- Tested in Magento 2.4.9 CE, 2.4.7-p10 CE and 2.4.3 CE
- Stability: Stable Build

## Installation guide
The instructions to install this module are:
```
composer require oag/module-redsys
php bin/magento module:enable OAG_Redsys # If you upload via FTP
php bin/magento setup:upgrade
php bin/magento setup:di:compile
php bin/magento setup:static-content:deploy
php bin/magento cache:flush
```
## Uninstallation guide
You can execute command ```php bin/magento module:uninstall OAG_Redsys``` to uninstall module. Also, please refresh magento cache after uninstall.

## Key Features
* Card and Bizum as two independent payment methods in checkout
* Each method uses its own configuration (environment, merchant number, terminal and secret key)
* Create order only when Redsys confirm the payment (no more orders with pending status)
* No redirection pages in checkout (we use new webapi methods to avoid this step tipical in Magento 1)

## Configuration
Enable and configure each method in **Stores > Configuration > Sales > Payment Methods**:

* **Redsys credit card**
* **Redsys Bizum payments**

Bizum also has to be enabled for the terminal in the Redsys administration panel. The bank notification (`Ds_Merchant_MerchantURL`) creates the order; the customer is then returned to the store.

## Logs

The module writes its own log in `var/log/redsys.log` (payment notifications that
Redsys sends to the store, rejected callbacks, errors preparing the payment).
Entries with level `CRITICAL` mean that Redsys notified an authentic payment but
the order could not be created, so the customer may have been charged: check
them against the Redsys panel. Magento does not rotate custom logs, so add this
file to your logrotate configuration.

## Future Features
* Accepts SOAP integration with Redsys
* Add transaction information in order