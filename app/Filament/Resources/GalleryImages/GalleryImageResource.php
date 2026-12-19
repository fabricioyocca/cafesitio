<?php

namespace App\Filament\Resources\GalleryImages;

use App\Filament\Forms\ImageUpload;
use App\Filament\Resources\GalleryImages\Pages\ManageGalleryImages;
use App\Models\GalleryImage;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class GalleryImageResource extends Resource
{
    protected static ?string $model = GalleryImage::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static string|UnitEnum|null $navigationGroup = 'Contenido';

    protected static ?int $navigationSort = 30;

    protected static ?string $modelLabel = 'foto';

    protected static ?string $pluralModelLabel = 'galería';

    protected static ?string $navigationLabel = 'Galería';

    protected static ?string $slug = 'galeria';

    protected static ?string $recordTitleAttribute = 'alt';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                ImageUpload::make('image', 'gallery', 'square', 'Rincón acogedor de una cafetería con plantas y madera')->label('Foto')->required()->columnSpanFull(),
                TextInput::make('alt')
                    ->label('Descripción (texto alternativo)')
                    ->required()
                    ->maxLength(180),
                TextInput::make('category')
                    ->label('Categoría')
                    ->datalist(fn (): array => GalleryImage::query()->whereNotNull('category')->distinct()->pluck('category')->all())
                    ->maxLength(60),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->paginated([12, 24, 48])
            ->columns([
                ImageColumn::make('image')->label('Foto')->disk('public')->imageHeight(80),
                TextColumn::make('alt')->label('Descripción')->searchable()->limit(60),
                TextColumn::make('category')->label('Categoría')->badge()->searchable(),
            ])
            ->filters([
                SelectFilter::make('category')
                    ->label('Categoría')
                    ->options(fn (): array => GalleryImage::query()->whereNotNull('category')->distinct()->pluck('category', 'category')->all()),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageGalleryImages::route('/'),
        ];
    }
}
