<?php

namespace App\Filament\Resources\SiteSections\Schemas;

use App\Filament\Forms\ImageUpload;
use App\Models\SiteSection;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class SiteSectionForm
{
    /** @var list<string> */
    private const SECTIONS_WITH_IMAGE = ['hero', 'identity', 'space'];

    /** @var list<string> */
    private const SECTIONS_WITH_SECONDARY_IMAGE = ['identity', 'space'];

    public static function configure(Schema $schema): Schema
    {
        $hasImage = fn (?SiteSection $record): bool => in_array($record?->key, self::SECTIONS_WITH_IMAGE, true);
        $hasSecondaryImage = fn (?SiteSection $record): bool => in_array($record?->key, self::SECTIONS_WITH_SECONDARY_IMAGE, true);

        return $schema
            ->columns(2)
            ->components([
                Section::make('Textos')
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('eyebrow')->label('Antetítulo')->maxLength(80),
                        TextInput::make('title')->label('Título')->required()->maxLength(140),
                        Textarea::make('body')
                            ->label('Texto')
                            ->rows(5)
                            ->helperText('Dejá una línea en blanco para separar párrafos.'),
                    ]),
                Section::make('Imagen principal')
                    ->visible($hasImage)
                    ->schema([
                        ImageUpload::make('image', 'sections', 'portrait', 'Taza de café de especialidad en luz cálida sobre fondo crema')->label('Imagen'),
                        TextInput::make('image_alt')->label('Texto alternativo')->requiredWith('image')->maxLength(180),
                    ]),
                Section::make('Imagen secundaria')
                    ->visible($hasSecondaryImage)
                    ->schema([
                        ImageUpload::make('secondary_image', 'sections', 'portrait', 'Detalle del interior de la cafetería')->label('Imagen'),
                        TextInput::make('secondary_image_alt')->label('Texto alternativo')->requiredWith('secondary_image')->maxLength(180),
                    ]),
            ]);
    }
}
