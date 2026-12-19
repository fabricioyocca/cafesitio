<?php

namespace App\Services\ImageGeneration;

use RuntimeException;

/**
 * Failure with a message that is safe to show in the panel (never contains the API key).
 */
class ImageGenerationException extends RuntimeException {}
