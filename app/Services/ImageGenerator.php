<?php

namespace App\Services;

use App\Services\ImageGeneration\FakeImageDriver;
use App\Services\ImageGeneration\ImageGenerationDriver;
use App\Services\ImageGeneration\ImageGenerationException;
use App\Services\ImageGeneration\OpenAiImageDriver;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Generates editorial photos with the AI driver configured in .env (IMAGE_AI_DRIVER / IMAGE_AI_API_KEY)
 * and stores them like any other upload (WebP + thumbnail).
 */
class ImageGenerator
{
    public const PREVIEW_DIRECTORY = 'ai-previews';

    public const STYLE = 'Fotografía editorial cálida para una cafetería de autor, luz natural suave, tonos crema, beige y madera, '
        .'profundidad de campo corta, composición sobria y elegante. Sin texto, sin letras, sin logos, sin marcas de agua y sin personas reconocibles.';

    private ?ImageGenerationDriver $driver;

    public function __construct(private readonly ImageProcessor $processor, ?ImageGenerationDriver $driver = null)
    {
        $this->driver = $driver ?? self::driverFromConfig();
    }

    public function isEnabled(): bool
    {
        return $this->driver !== null;
    }

    public function disabledReason(): string
    {
        return 'La generación con IA está desactivada: configurá IMAGE_AI_DRIVER e IMAGE_AI_API_KEY en el archivo .env.';
    }

    /**
     * Generate an image and store it as WebP (with thumbnail) in the given public-disk directory.
     *
     * @param  'square'|'landscape'|'portrait'  $orientation
     *
     * @throws ImageGenerationException
     */
    public function generateAndStore(string $prompt, string $directory, string $orientation = 'landscape'): string
    {
        if ($this->driver === null) {
            throw new ImageGenerationException($this->disabledReason());
        }

        $prompt = trim($prompt);

        if ($prompt === '') {
            throw new ImageGenerationException('Escribí una descripción de la imagen.');
        }

        $contents = $this->driver->generate($prompt.'. '.self::STYLE, $orientation);

        try {
            return $this->processor->storeContents($contents, $directory);
        } catch (Throwable $exception) {
            throw new ImageGenerationException('La imagen generada no se pudo procesar.', previous: $exception);
        }
    }

    /**
     * Store a preview for the panel, clearing previews older than an hour that were never accepted.
     *
     * @param  'square'|'landscape'|'portrait'  $orientation
     *
     * @throws ImageGenerationException
     */
    public function generatePreview(string $prompt, string $orientation = 'landscape'): string
    {
        $this->prunePreviews();

        return $this->generateAndStore($prompt, self::PREVIEW_DIRECTORY, $orientation);
    }

    /**
     * Move an accepted preview to its final directory.
     */
    public function acceptPreview(string $previewPath, string $directory): string
    {
        if (! str_starts_with($previewPath, self::PREVIEW_DIRECTORY.'/') || str_contains($previewPath, '..')) {
            throw new ImageGenerationException('La vista previa no es válida. Generá la imagen de nuevo.');
        }

        $disk = Storage::disk(ImageProcessor::DISK);

        if (! $disk->exists($previewPath)) {
            throw new ImageGenerationException('La vista previa expiró. Generá la imagen de nuevo.');
        }

        $path = $this->processor->store($disk->path($previewPath), $directory);
        $this->processor->delete($previewPath);

        return $path;
    }

    public function discardPreview(?string $previewPath): void
    {
        if ($previewPath !== null && str_starts_with($previewPath, self::PREVIEW_DIRECTORY.'/')) {
            $this->processor->delete($previewPath);
        }
    }

    /**
     * Append a row to the AI table in CREDITS.md. Never fails: a read-only deploy just skips it.
     */
    public function recordCredit(string $target, string $path, string $prompt): void
    {
        $creditsPath = (string) config('services.image_ai.credits_path');

        if (! is_file($creditsPath) || ! is_writable($creditsPath)) {
            return;
        }

        $row = sprintf(
            '| %s | %s | `%s` | %s · %s | %s |',
            now()->format('Y-m-d'),
            str_replace('|', '/', $target),
            $path,
            config('services.image_ai.driver'),
            config('services.image_ai.model'),
            str_replace(['|', "\n", "\r"], ['/', ' ', ' '], trim($prompt)),
        );

        @file_put_contents($creditsPath, $row.PHP_EOL, FILE_APPEND | LOCK_EX);
    }

    public function prunePreviews(): void
    {
        $disk = Storage::disk(ImageProcessor::DISK);
        $expiresBefore = now()->subHour()->getTimestamp();

        foreach ($disk->allFiles(self::PREVIEW_DIRECTORY) as $file) {
            if ($disk->lastModified($file) < $expiresBefore) {
                $disk->delete($file);
            }
        }
    }

    private static function driverFromConfig(): ?ImageGenerationDriver
    {
        $config = config('services.image_ai');

        return match ($config['driver'] ?? null) {
            'openai' => filled($config['api_key'] ?? null)
                ? new OpenAiImageDriver($config['api_key'], $config['model'], $config['quality'], (int) $config['timeout'])
                : null,
            'fake' => new FakeImageDriver,
            default => null,
        };
    }
}
