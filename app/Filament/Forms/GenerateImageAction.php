<?php

namespace App\Filament\Forms;

use App\Services\ImageGeneration\ImageGenerationException;
use App\Services\ImageGenerator;
use App\Services\ImageProcessor;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Image;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * "Generar imagen con IA" next to an image field: prompt → preview → Aceptar / Regenerar / Descartar.
 * Accepting stores the image exactly like a normal upload (WebP + thumbnail).
 */
class GenerateImageAction
{
    private const SESSION_KEY = 'filament.ai-accepted-images';

    /**
     * Server-side record of AI images accepted by this user, so the upload field trusts only those paths.
     */
    public static function wasAcceptedInSession(string $path): bool
    {
        return in_array($path, session()->get(self::SESSION_KEY, []), true);
    }

    /**
     * @param  'square'|'landscape'|'portrait'  $orientation
     */
    public static function make(string $directory, string $orientation = 'landscape', string $suggestedPrompt = ''): Action
    {
        $generator = app(ImageGenerator::class);

        return Action::make('generateImageWithAi')
            ->label('Generar imagen con IA')
            ->icon(Heroicon::OutlinedSparkles)
            ->disabled(! $generator->isEnabled())
            ->tooltip($generator->isEnabled() ? null : $generator->disabledReason())
            ->modalHeading('Generar imagen con IA')
            ->modalDescription('Describí la foto. Se agrega automáticamente el estilo de MANINA: fotografía editorial cálida, luz natural, sin texto ni personas reconocibles.')
            ->modalWidth('2xl')
            ->modalSubmitActionLabel('Aceptar')
            ->modalCancelActionLabel('Descartar')
            ->schema([
                Textarea::make('prompt')
                    ->label('Descripción')
                    ->default($suggestedPrompt)
                    ->required()
                    ->rows(3)
                    ->maxLength(1000),
                Hidden::make('preview')
                    ->required()
                    ->validationMessages(['required' => 'Generá una vista previa antes de aceptar.']),
                Actions::make([
                    Action::make('generatePreview')
                        ->label(fn (Get $get): string => filled($get('preview')) ? 'Regenerar' : 'Generar vista previa')
                        ->icon(Heroicon::OutlinedArrowPath)
                        ->action(function (Get $get, Set $set) use ($orientation): void {
                            $generator = app(ImageGenerator::class);

                            try {
                                $preview = $generator->generatePreview((string) $get('prompt'), $orientation);
                            } catch (ImageGenerationException $exception) {
                                Notification::make()->danger()->title('No se pudo generar la imagen')->body($exception->getMessage())->send();

                                return;
                            }

                            $generator->discardPreview($get('preview'));
                            $set('preview', $preview);
                        }),
                ])->key('aiPreviewActions'),
                Image::make(
                    fn (Get $get): string => filled($get('preview')) ? Storage::disk(ImageProcessor::DISK)->url($get('preview')) : '',
                    'Vista previa de la imagen generada',
                )
                    ->imageWidth('100%')
                    ->visible(fn (Get $get): bool => filled($get('preview'))),
                Text::make('La generación puede tardar hasta un minuto.')
                    ->visible(fn (Get $get): bool => blank($get('preview'))),
            ])
            ->action(function (array $data, FileUpload $component) use ($directory): void {
                $generator = app(ImageGenerator::class);

                try {
                    $path = $generator->acceptPreview($data['preview'], $directory);
                } catch (ImageGenerationException $exception) {
                    Notification::make()->danger()->title('No se pudo guardar la imagen')->body($exception->getMessage())->send();

                    return;
                }

                $generator->recordCredit('Panel: '.$directory, $path, (string) $data['prompt']);
                session()->push(self::SESSION_KEY, $path);
                $component->state([(string) Str::uuid() => $path]);
                $component->callAfterStateUpdated();

                Notification::make()->success()->title('Imagen generada')->body('Revisá el texto alternativo y guardá los cambios.')->send();
            });
    }
}
