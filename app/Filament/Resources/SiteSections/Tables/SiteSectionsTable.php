<?php

namespace App\Filament\Resources\SiteSections\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SiteSectionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('id')
            ->paginated(false)
            ->columns([
                TextColumn::make('name')->label('Sección')->weight('medium'),
                TextColumn::make('title')->label('Título')->limit(60),
                ImageColumn::make('image')->label('Imagen')->disk('public')->square(),
                TextColumn::make('updated_at')->label('Actualizada')->since(),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
