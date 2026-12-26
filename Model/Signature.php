<?php
namespace OAG\Redsys\Model;
use OAG\Redsys\Gateway\Config\Pool as ConfigPool;
use OAG\Redsys\Gateway\Config\Redsys;
use Magento\Framework\Exception\LocalizedException;
use OAG\Redsys\Model\Base64Url;

class Signature
{
    /**
     * Minimum size of the merchant secret key once base64 decoded: 3DES uses a 24 bytes key
     * (the Redsys test key is 32 base64 characters = 24 bytes). Longer keys are not rejected:
     * OpenSSL uses the first 24 bytes.
     */
    const SECRET_KEY_MIN_BYTES = 24;

    /**
     * @var ConfigPool
     */
    protected $configPool;

    /**
     * @var OAG\Redsys\Model\Base64Url
     */
    protected $base64Url;

    /**
     * @inheritDoc
     *
     * @param ConfigPool $configPool
     * @param Base64Url $base64Url
     */
    public function __construct(
        ConfigPool $configPool,
        Base64Url $base64Url
    ) {
        $this->configPool = $configPool;
        $this->base64Url = $base64Url;
    }

    /**
     * Generate signature to send to Redsys platform
     *
     * @param string $incrementId
     * @param string $merchantParameters
     * @param string $methodCode Payment method whose secret key signs the message
     * @return string
     */
    public function generateRequestSignature(string $incrementId, string $merchantParameters, string $methodCode): string
    {
        return base64_encode($this->generateSignature($incrementId, $merchantParameters, $methodCode));
    }

    /**
     * Generate signature that recieve from Redsys platform
     *
     * @param string $incrementId
     * @param string $merchantParameters
     * @param string $methodCode Payment method whose secret key signs the message
     * @return string
     */
    public function generateResponseSignature(string $incrementId, string $merchantParameters, string $methodCode): string
    {
        return $this->base64Url->encode(
            (string) $this->generateSignature($incrementId, $merchantParameters, $methodCode)
        );
    }

    /**
     * Generate Redsys signature
     *
     * @param string $incrementId
     * @param string $merchantParameters
     * @param string $methodCode
     * @return string|false
     * @throws LocalizedException
     */
    protected function generateSignature(string $incrementId, string $merchantParameters, string $methodCode)
    {
        $keySha256 = (string) $this->configPool->get($methodCode)->getValue(Redsys::KEY_SECRET_KEY);

        /**
         * Fail closed: openssl_encrypt() silently pads a short/empty key with
         * zero bytes, which would make every signature computable by anyone.
         */
        $key = base64_decode(trim($keySha256), true);
        if ($key === false || strlen($key) < self::SECRET_KEY_MIN_BYTES) {
            throw new LocalizedException(__('Redsys secret key is missing or invalid.'));
        }
        $key = $this->encrypt3DES($incrementId, $key);
        return hash_hmac('sha256', $merchantParameters, $key, true);
    }

    /**
     * Generate 3DES encryption
     *
     * @param string $message
     * @param string $key
     * @return string
     * @throws LocalizedException
     */
    protected function encrypt3DES(string $message, string $key): string
    {
        $bytes = [0, 0, 0, 0, 0, 0, 0, 0];
        $iv = implode(array_map("chr", $bytes));
        $long = ceil(strlen($message) / 16) * 16;
        $message = $message . str_repeat("\0", $long - strlen($message));
        $encrypted = openssl_encrypt(
            $message,
            'des-ede3-cbc',
            $key,
            OPENSSL_RAW_DATA,
            $iv
        );
        $derivedKey = is_string($encrypted) ? substr($encrypted, 0, $long) : '';

        /**
         * Fail closed: a failed encryption (false) or an empty message would
         * leave an empty HMAC key, and a signature made with an empty key can
         * be computed by anyone.
         */
        if ($derivedKey === '') {
            throw new LocalizedException(__('Redsys signature could not be computed.'));
        }
        return $derivedKey;
    }
}
