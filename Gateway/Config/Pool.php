<?php

namespace OAG\Redsys\Gateway\Config;

use Magento\Framework\Exception\NotFoundException;

/**
 * Configuration of every payment method of the module, by method code
 */
class Pool
{
    /**
     * @var Redsys[]
     */
    private $configs;

    /**
     * @param Redsys[] $configs
     */
    public function __construct(array $configs = [])
    {
        $this->configs = $configs;
    }

    /**
     * Get the configuration of a payment method
     *
     * @param string $methodCode
     * @return Redsys
     * @throws NotFoundException
     */
    public function get(string $methodCode): Redsys
    {
        if (!isset($this->configs[$methodCode])) {
            throw new NotFoundException(
                __('There is no Redsys configuration for the payment method "%1".', $methodCode)
            );
        }

        return $this->configs[$methodCode];
    }

    /**
     * Check if a payment method belongs to the module
     *
     * @param string $methodCode
     * @return bool
     */
    public function has(string $methodCode): bool
    {
        return isset($this->configs[$methodCode]);
    }
}
