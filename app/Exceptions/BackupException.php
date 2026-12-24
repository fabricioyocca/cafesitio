<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * A backup could not be made or restored. The message is for the administrator.
 */
class BackupException extends RuntimeException {}
