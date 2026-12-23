<?php

namespace App\Filament\Resources\Products\Tables;

use App\Enums\TakeawayMode;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Radio;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->columns([
                ImageColumn::make('image')->label('Foto')->disk('public')->square(),
                TextColumn::make('name')->label('Nombre')->searchable()->sortable(),
                TextColumn::make('category.name')->label('Categoría')->badge()->sortable(),
                TextColumn::make('price')->label('Precio')->money('ARS', locale: 'es_AR')->sortable(),
                TextColumn::make('takeaway_mode')->label('Para llevar')->badge()->formatStateUsing(fn (TakeawayMode $state): string => $state->shortLabel())->color('gray'),
                ToggleColumn::make('is_featured')->label('Destacado'),
                ToggleColumn::make('is_active')->label('Activo'),
                TextColumn::make('updated_at')->label('Actualizado')->since()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('product_category_id')->label('Categoría')->relationship('category', 'name'),
                TernaryFilter::make('is_active')->label('Activo'),
                TernaryFilter::make('is_featured')->label('Destacado'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkAction::make('setTakeawayMode')
                    ->label('Para llevar')
                    ->icon(Heroicon::OutlinedShoppingBag)
                    ->schema([
                        Radio::make('takeaway_mode')->label('¿Cómo se vende para llevar?')->options(TakeawayMode::class)->required(),
                    ])
                    ->action(fn (Collection $records, array $data) => $records->each->update($data))
                    ->deselectRecordsAfterCompletion(),
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
