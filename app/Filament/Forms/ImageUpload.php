<?php

namespace App\Filament\Forms;

use App\Services\ImageProcessor;
use Filament\Forms\Components\FileUpload;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * Image field shared by every resource: JPG/PNG/WebP up to 5 MB, stored as WebP with a thumbnail.
 */
class ImageUpload
{
    public static function make(string $name, string $directory): FileUpload
    {
        return FileUpload::make($name)
            ->image()
            ->disk(ImageProcessor::DISK)
            ->directory($directory)
            ->visibility('public')
            ->acceptedFileTypes(ImageProcessor::ACCEPTED_MIME_TYPES)
            ->maxSize(ImageProcessor::MAX_UPLOAD_KILOBYTES)
            ->imageEditor()
            ->preventFilePathTampering()
            ->helperText('JPG, PNG o WebP, hasta 5 MB. Se convierte a WebP automáticamente.')
            ->saveUploadedFileUsing(fn (TemporaryUploadedFile $file): string => app(ImageProcessor::class)->store($file->getRealPath(), $directory));
    }
}
