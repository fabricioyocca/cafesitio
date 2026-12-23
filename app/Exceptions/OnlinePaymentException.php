<?php

namespace App\Exceptions;

use Exception;

/**
 * The customer cannot start paying. The message is written for them.
 */
class OnlinePaymentException extends Exception {}
