<?php
namespace OAG\Redsys\Model;
use OAG\Redsys\Model\MerchantParameters\Currency;
use OAG\Redsys\Model\MerchantParameters\Language;
use OAG\Redsys\Model\MerchantParameters\ProductDescription;
use OAG\Redsys\Model\MerchantParameters\TotalAmount;
use OAG\Redsys\Model\MerchantParameters\Emv3ds;
use OAG\Redsys\Gateway\Config\Pool as ConfigPool;
use OAG\Redsys\Gateway\Config\Redsys;
use OAG\Redsys\Model\ConfigInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Quote\Model\Quote;
use Magento\Framework\UrlInterface;

class MerchantParameters
{
    /**
     * @var ScopeConfigInterface
     */
    protected $scopeConfig;

    /**
     * @var Currency
     * @todo: conver to interface
     */
    protected $currency;

    /**
     * @var Language
     * @todo: conver to interface
     */
    protected $language;

    /**
     * @var ProductDescription
     */
    protected $productDescription;

    /**
     * @var UrlInterface
     */
    protected $url;

    /**
     * @var TotalAmount
     * @todo: conver to interface
     */
    protected $totalAmount;

    /**
     * @var Emv3ds
     */
    protected $emv3ds;

    /**
     * @var ConfigPool
     */
    protected $configPool;

    /**
     * Construct function
     *
     * @param ScopeConfigInterface $scopeConfig
     * @param Currency $currency
     * @param Language $language
     * @param ProductDescription $productDescription
     * @param ConfigPool $configPool
     */
    public function __construct(
        ScopeConfigInterface $scopeConfig,
        Currency $currency,
        Language $language,
        ProductDescription $productDescription,
        UrlInterface $url,
        TotalAmount $totalAmount,
        Emv3ds $emv3ds,
        ConfigPool $configPool
    ) {
        $this->scopeConfig = $scopeConfig;
        $this->currency = $currency;
        $this->language = $language;
        $this->productDescription = $productDescription;
        $this->url = $url;
        $this->totalAmount = $totalAmount;
        $this->emv3ds = $emv3ds;
        $this->configPool = $configPool;
    }

    /**
     * Generate signature to send to Redsys platform
     *
     * @param Quote $quote
     * @return string
     */
    public function execute(Quote $quote): string
    {
        $methodCode = (string) $quote->getPayment()->getMethod();
        $config = $this->configPool->get($methodCode);
        $merchantCode = $config->getValue(Redsys::KEY_MERCHANT_CODE);
        $merchantName = $config->getValue(Redsys::KEY_MERCHANT_NAME);
        $transaction = $config->getValue(Redsys::KEY_TRANSACTION_TYPE);
        $terminal = $config->getValue(Redsys::KEY_TERMINAL);
        $sendEmv3ds = $config->getValue(Redsys::KEY_SEND_EMV3DS);
        $codeLanguage = $this->scopeConfig->getValue('general/locale/code', ScopeInterface::SCOPE_STORE);

        /**
         * @todo: missign optionals params:
         * Ds_Merchant_Titular
         */
        $result = [
            'Ds_Merchant_Amount' => $this->totalAmount->execute($quote),
            'Ds_Merchant_Order' => $quote->getReservedOrderId(),
            'Ds_Merchant_MerchantCode' => $merchantCode,
            'Ds_Merchant_Currency' => $this->currency->getCurrency($quote->getQuoteCurrencyCode()),
            'Ds_Merchant_TransactionType' => $transaction,
            'Ds_Merchant_Terminal' => $terminal,
            'Ds_Merchant_MerchantURL' => $this->url->getUrl(ConfigInterface::CALLBACK_PROCESS_PAYMENT_URL),
            'Ds_Merchant_UrlOK' => $this->url->getUrl(ConfigInterface::CALLBACK_SUCCESS_URL),
            'Ds_Merchant_UrlKO' => $this->url->getUrl(ConfigInterface::CALLBACK_ERROR_URL),
            'Ds_Merchant_ConsumerLanguage' => $this->language->getLanguageByCode($codeLanguage),
            'Ds_Merchant_ProductDescription' => $this->productDescription->execute($quote),
            'Ds_Merchant_PayMethods' => $config->getValue(Redsys::KEY_PAY_METHODS),
            'Ds_Merchant_MerchantData' => json_encode(['quote_id' => $quote->getId(), 'payment_method' => $methodCode])
        ];

        if (!empty($merchantName) && strlen($merchantName) <= ConfigInterface::MERCHANT_NAME_MAX_LENGTH) {
            $result['Ds_Merchant_MerchantName'] = $merchantName;
        }

        if ($sendEmv3ds) {
            $emv3ds = $this->emv3ds->execute($quote);
            if ($emv3ds) {
                $result['Ds_Merchant_EMV3DS'] = json_encode($emv3ds);
            }
        }

        return base64_encode(json_encode($result));
    }
}
