<?php

namespace App\Filament\Resources\Posts\Schemas;

use App\Filament\Forms\ImageUpload;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PostForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Section::make('Novedad')
                    ->columnSpan(2)
                    ->schema([
                        TextInput::make('title')->label('Título')->required()->maxLength(140),
                        Textarea::make('excerpt')
                            ->label('Resumen')
                            ->helperText('Se muestra en la tarjeta del sitio. Máximo 300 caracteres.')
                            ->rows(2)
                            ->maxLength(300),
                        Textarea::make('body')->label('Texto')->rows(8),
                    ]),
                Section::make('Publicación')
                    ->columnSpan(1)
                    ->schema([
                        Toggle::make('is_published')->label('Publicado')->default(true),
                        DateTimePicker::make('published_at')
                            ->label('Fecha de publicación')
                            ->native(false)
                            ->seconds(false)
                            ->default(now())
                            ->required(),
                        ImageUpload::make('image', 'posts', 'landscape', 'Escena de cafetería que acompañe esta novedad')->label('Imagen'),
                        TextInput::make('image_alt')
                            ->label('Texto alternativo')
                            ->requiredWith('image')
                            ->maxLength(180),
                    ]),
            ]);
    }
}
