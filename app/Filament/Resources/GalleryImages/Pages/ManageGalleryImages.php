<?php

namespace App\Filament\Resources\GalleryImages\Pages;

use App\Filament\Forms\ImageUpload;
use App\Filament\Resources\GalleryImages\GalleryImageResource;
use App\Models\GalleryImage;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

class ManageGalleryImages extends ManageRecords
{
    protected static string $resource = GalleryImageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('uploadMany')
                ->label('Subir varias fotos')
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->modalHeading('Subir varias fotos a la galería')
                ->modalSubmitActionLabel('Agregar a la galería')
                ->schema([
                    ImageUpload::make('photos', 'gallery', null)
                        ->label('Fotos')
                        ->multiple()
                        ->maxFiles(20)
                        ->imageEditor(false)
                        ->panelLayout('grid')
                        ->required(),
                    TextInput::make('alt')
                        ->label('Descripción común')
                        ->default('Foto de MANINA')
                        ->required()
                        ->maxLength(150)
                        ->helperText('Después podés editar la descripción de cada foto.'),
                    TextInput::make('category')->label('Categoría')->maxLength(60),
                ])
                ->action(function (array $data): void {
                    $nextOrder = (int) GalleryImage::query()->max('sort_order') + 1;

                    foreach (array_values($data['photos']) as $index => $path) {
                        GalleryImage::query()->create([
                            'image' => $path,
                            'alt' => $data['alt'],
                            'category' => $data['category'] ?? null,
                            'sort_order' => $nextOrder + $index,
                        ]);
                    }

                    Notification::make()
                        ->success()
                        ->title(count($data['photos']).' fotos agregadas a la galería')
                        ->send();
                }),
            CreateAction::make()->label('Agregar una foto'),
        ];
    }
}
