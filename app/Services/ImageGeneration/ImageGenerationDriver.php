<?php

namespace App\Services\ImageGeneration;

interface ImageGenerationDriver
{
    /**
     * Generate one image and return its binary contents (PNG, JPEG or WebP).
     *
     * @param  'square'|'landscape'|'portrait'  $orientation
     *
     * @throws ImageGenerationException
     */
    public function generate(string $prompt, string $orientation = 'landscape'): string;
}
