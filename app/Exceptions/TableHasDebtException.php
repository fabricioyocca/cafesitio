<?php

namespace App\Exceptions;

use Exception;

/**
 * The table was not closed because something is unpaid and nobody explained why.
 */
class TableHasDebtException extends Exception {}
