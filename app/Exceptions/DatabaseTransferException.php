<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * The data could not be moved to the new database. The message is shown in the console.
 */
class DatabaseTransferException extends RuntimeException {}
