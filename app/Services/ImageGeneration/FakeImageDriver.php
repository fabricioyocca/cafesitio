<?php

namespace App\Services\ImageGeneration;

/**
 * Offline driver for tests and local demos: paints a warm gradient instead of calling an API.
 */
class FakeImageDriver implements ImageGenerationDriver
{
    /** @var list<string> */
    public array $prompts = [];

    public function generate(string $prompt, string $orientation = 'landscape'): string
    {
        $this->prompts[] = $prompt;

        [$width, $height] = match ($orientation) {
            'square' => [512, 512],
            'portrait' => [512, 768],
            default => [768, 512],
        };

        $image = imagecreatetruecolor($width, $height);

        for ($y = 0; $y < $height; $y++) {
            $ratio = $y / $height;
            $color = imagecolorallocate($image, (int) (242 - 60 * $ratio), (int) (239 - 75 * $ratio), (int) (232 - 95 * $ratio));
            imageline($image, 0, $y, $width, $y, $color);
        }

        ob_start();
        imagepng($image);

        return (string) ob_get_clean();
    }
}
