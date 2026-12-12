<?php

namespace App\Services\Sms;

/** Providers throw this when a message could not be handed over. */
class SmsDeliveryException extends \RuntimeException
{
}
