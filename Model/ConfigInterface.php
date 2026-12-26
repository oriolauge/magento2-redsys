<?php

namespace OAG\Redsys\Model;

/**
 * Interface ConfigInterface
 */
interface ConfigInterface
{
    /**
     * Holds callback urls
     */
    const CALLBACK_ERROR_URL = 'redsys/callback/error';
    const CALLBACK_SUCCESS_URL = 'redsys/callback/success';
    const CALLBACK_PROCESS_PAYMENT_URL = 'redsys/callback/processpayment';

    /**
     * Holds max length copied from Redsys documentation
     */
    const MERCHANT_NAME_MAX_LENGTH = 25;
}
