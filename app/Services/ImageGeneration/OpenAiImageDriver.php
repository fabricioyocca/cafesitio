<?php

namespace App\Services\ImageGeneration;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * OpenAI Images API: POST /v1/images/generations (GPT image models always return base64).
 *
 * @see https://developers.openai.com/api/reference/resources/images
 */
class OpenAiImageDriver implements ImageGenerationDriver
{
    private const ENDPOINT = 'https://api.openai.com/v1/images/generations';

    /** @var array<string, string> */
    private const SIZES = [
        'square' => '1024x1024',
        'landscape' => '1536x1024',
        'portrait' => '1024x1536',
    ];

    public function __construct(
        private readonly string $apiKey,
        private readonly string $model,
        private readonly string $quality,
        private readonly int $timeoutSeconds,
    ) {}

    public function generate(string $prompt, string $orientation = 'landscape'): string
    {
        try {
            $response = Http::withToken($this->apiKey)
                ->acceptJson()
                ->connectTimeout(10)
                ->timeout($this->timeoutSeconds)
                ->retry(2, 1500, fn (\Throwable $exception): bool => $exception instanceof ConnectionException, throw: false)
                ->post(self::ENDPOINT, [
                    'model' => $this->model,
                    'prompt' => $prompt,
                    'size' => self::SIZES[$orientation] ?? self::SIZES['landscape'],
                    'quality' => $this->quality,
                    'output_format' => 'webp',
                    'n' => 1,
                ]);
        } catch (ConnectionException $exception) {
            Log::warning('Image generation timed out or could not connect.', ['message' => $exception->getMessage()]);

            throw new ImageGenerationException('El servicio de imágenes no respondió a tiempo. Probá de nuevo en unos minutos.', previous: $exception);
        }

        if ($response->failed()) {
            Log::warning('Image generation request failed.', ['status' => $response->status(), 'error' => $response->json('error.message')]);

            throw new ImageGenerationException(match (true) {
                $response->status() === 401 => 'La clave IMAGE_AI_API_KEY no es válida.',
                $response->status() === 429 => 'Se alcanzó el límite de uso del servicio de imágenes. Probá más tarde.',
                $response->status() === 400 => 'El servicio rechazó el pedido. Probá reformular la descripción.',
                default => 'El servicio de imágenes devolvió un error ('.$response->status().').',
            }, previous: $response->toException() ?? new RequestException($response));
        }

        $contents = base64_decode((string) $response->json('data.0.b64_json'), true);

        if ($contents === false || $contents === '') {
            throw new ImageGenerationException('El servicio de imágenes no devolvió ninguna imagen.');
        }

        return $contents;
    }
}
