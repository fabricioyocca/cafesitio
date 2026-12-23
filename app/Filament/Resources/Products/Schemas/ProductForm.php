<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Enums\TakeawayMode;
use App\Filament\Forms\ImageUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Section::make('Producto')
                    ->columnSpan(2)
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Nombre')
                            ->required()
                            ->maxLength(120),
                        Select::make('product_category_id')
                            ->label('Categoría')
                            ->relationship('category', 'name', fn ($query) => $query->orderBy('sort_order'))
                            ->searchable()
                            ->preload()
                            ->required()
                            ->createOptionForm([
                                TextInput::make('name')->label('Nombre de la categoría')->required()->maxLength(60),
                            ]),
                        Textarea::make('description')
                            ->label('Descripción')
                            ->rows(3)
                            ->maxLength(500)
                            ->columnSpanFull(),
                        TextInput::make('price')
                            ->label('Precio')
                            ->required()
                            ->numeric()
                            ->minValue(0)
                            ->step('0.01')
                            ->prefix('$'),
                        TextInput::make('sort_order')
                            ->label('Orden')
                            ->numeric()
                            ->default(0)
                            ->helperText('También podés reordenar arrastrando en el listado.'),
                        Select::make('takeaway_mode')
                            ->label('Para llevar')
                            ->options(TakeawayMode::class)
                            ->default(TakeawayMode::Prepaid)
                            ->selectablePlaceholder(false)
                            ->required()
                            ->columnSpanFull(),
                    ]),
                Section::make('Imagen y visibilidad')
                    ->columnSpan(1)
                    ->schema([
                        ImageUpload::make('image', 'products', 'square', 'Primer plano de un producto de cafetería sobre mesa de madera clara')->label('Imagen'),
                        TextInput::make('image_alt')
                            ->label('Texto alternativo')
                            ->helperText('Describe la foto para lectores de pantalla y buscadores.')
                            ->requiredWith('image')
                            ->maxLength(180),
                        Toggle::make('is_featured')->label('Destacado'),
                        Toggle::make('is_active')->label('Activo (visible en la carta)')->default(true),
                    ]),
                Section::make('Personalización')
                    ->description('Lo que el cliente puede cambiar cuando pide desde la mesa o para llevar. Además siempre puede escribir una aclaración.')
                    ->columnSpanFull()
                    ->columns(2)
                    ->schema([
                        Repeater::make('removableIngredients')
                            ->label('Ingredientes que se pueden quitar')
                            ->relationship()
                            ->orderColumn('sort_order')
                            ->defaultItems(0)
                            ->addActionLabel('Agregar ingrediente')
                            ->simple(TextInput::make('name')->label('Ingrediente')->placeholder('Tomate')->required()->maxLength(60)),
                        Repeater::make('extras')
                            ->label('Extras')
                            ->relationship()
                            ->orderColumn('sort_order')
                            ->defaultItems(0)
                            ->addActionLabel('Agregar extra')
                            ->columns(2)
                            ->schema([
                                TextInput::make('name')->label('Extra')->placeholder('Extra jamón')->required()->maxLength(60),
                                TextInput::make('price')->label('Precio')->required()->numeric()->minValue(0)->step('0.01')->default(0)->prefix('$'),
                            ]),
                    ]),
            ]);
    }
}
