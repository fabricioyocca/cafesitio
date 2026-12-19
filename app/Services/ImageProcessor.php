<?php

namespace App\Services;

use GdImage;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Stores uploaded images on the public disk as WebP, with a thumbnail next to them,
 * and removes both files when an image is replaced or its record is deleted.
 */
class ImageProcessor
{
    public const DISK = 'public';

    public const MAX_WIDTH = 1600;

    public const THUMBNAIL_WIDTH = 640;

    public const MAX_UPLOAD_KILOBYTES = 5120;

    /** @var list<string> */
    public const ACCEPTED_MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    private const QUALITY = 82;

    /**
     * Convert the image at $sourcePath to WebP and store it with its thumbnail.
     *
     * @return string Path of the stored image on the public disk.
     */
    public function store(string $sourcePath, string $directory): string
    {
        $image = $this->load($sourcePath);
        $directory = trim($directory, '/');
        $path = $directory.'/'.Str::uuid().'.webp';

        try {
            $this->disk()->put($path, $this->encode($this->resize($image, self::MAX_WIDTH)));
            $this->disk()->put(self::thumbnailPath($path), $this->encode($this->resize($image, self::THUMBNAIL_WIDTH)));
        } finally {
            imagedestroy($image);
        }

        return $path;
    }

    /**
     * Store raw image bytes, for example an image returned by an AI API.
     */
    public function storeContents(string $contents, string $directory): string
    {
        $temporaryPath = tempnam(sys_get_temp_dir(), 'manina-image-');
        file_put_contents($temporaryPath, $contents);

        try {
            return $this->store($temporaryPath, $directory);
        } finally {
            @unlink($temporaryPath);
        }
    }

    /**
     * Delete an image and its thumbnail. Bundled assets under /public/assets are never touched.
     */
    public function delete(?string $path): void
    {
        if (blank($path) || str_starts_with($path, 'assets/') || str_contains($path, '..')) {
            return;
        }

        $this->disk()->delete([$path, self::thumbnailPath($path)]);
    }

    public static function thumbnailPath(string $path): string
    {
        return dirname($path).'/thumbs/'.basename($path);
    }

    private function load(string $sourcePath): GdImage
    {
        $info = @getimagesize($sourcePath);
        $type = $info[2] ?? null;

        $image = match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($sourcePath),
            IMAGETYPE_PNG => @imagecreatefrompng($sourcePath),
            IMAGETYPE_WEBP => @imagecreatefromwebp($sourcePath),
            default => false,
        };

        if (! $image instanceof GdImage) {
            throw new InvalidArgumentException('El archivo no es una imagen JPG, PNG o WebP válida.');
        }

        if ($type === IMAGETYPE_JPEG) {
            $image = $this->applyExifOrientation($image, $sourcePath);
        }

        imagepalettetotruecolor($image);

        return $image;
    }

    private function applyExifOrientation(GdImage $image, string $sourcePath): GdImage
    {
        $orientation = function_exists('exif_read_data') ? (@exif_read_data($sourcePath)['Orientation'] ?? 1) : 1;

        $rotated = match ((int) $orientation) {
            3 => imagerotate($image, 180, 0),
            6 => imagerotate($image, -90, 0),
            8 => imagerotate($image, 90, 0),
            default => null,
        };

        if ($rotated instanceof GdImage) {
            imagedestroy($image);

            return $rotated;
        }

        return $image;
    }

    private function resize(GdImage $image, int $maxWidth): GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $targetWidth = min($width, $maxWidth);
        $targetHeight = (int) max(1, round($height * $targetWidth / $width));

        $canvas = imagecreatetruecolor($targetWidth, $targetHeight);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        imagecopyresampled($canvas, $image, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);

        return $canvas;
    }

    private function encode(GdImage $image): string
    {
        ob_start();
        imagewebp($image, null, self::QUALITY);
        imagedestroy($image);

        return (string) ob_get_clean();
    }

    private function disk(): Filesystem
    {
        return Storage::disk(self::DISK);
    }
}
