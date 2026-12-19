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
    /**
     * @param  'square'|'landscape'|'portrait'|null  $aiOrientation  Null hides the "Generar imagen con IA" action.
     */
    public static function make(string $name, string $directory, ?string $aiOrientation = 'landscape', string $aiSuggestedPrompt = ''): FileUpload
    {
        $field = FileUpload::make($name)
            ->image()
            ->disk(ImageProcessor::DISK)
            ->directory($directory)
            ->visibility('public')
            ->acceptedFileTypes(ImageProcessor::ACCEPTED_MIME_TYPES)
            ->maxSize(ImageProcessor::MAX_UPLOAD_KILOBYTES)
            ->imageEditor()
            ->preventFilePathTampering(allowFilePathUsing: fn (string $file): bool => GenerateImageAction::wasAcceptedInSession($file))
            ->helperText('JPG, PNG o WebP, hasta 5 MB. Se convierte a WebP automáticamente.')
            ->saveUploadedFileUsing(fn (TemporaryUploadedFile $file): string => app(ImageProcessor::class)->store($file->getRealPath(), $directory));

        if ($aiOrientation !== null) {
            $field->hintAction(GenerateImageAction::make($directory, $aiOrientation, $aiSuggestedPrompt));
        }

        return $field;
    }
}
