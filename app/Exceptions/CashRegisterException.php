<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * The register is not in the state the person saw. The message is for the staff.
 */
class CashRegisterException extends RuntimeException {}
