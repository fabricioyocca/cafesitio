<?php

namespace App\Filament\Resources\DiningTables\Pages;

use App\Filament\Resources\DiningTables\DiningTableResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

class ManageDiningTables extends ManageRecords
{
    protected static string $resource = DiningTableResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('printMenuQr')
                ->label('QR de la carta')
                ->icon(Heroicon::OutlinedBookOpen)
                ->color('gray')
                ->url(DiningTableResource::qrUrl('qr.menu'), shouldOpenInNewTab: true),
            Action::make('printAllQrs')
                ->label('Imprimir todos')
                ->icon(Heroicon::OutlinedPrinter)
                ->color('gray')
                ->url(DiningTableResource::qrUrl('qr.tables'), shouldOpenInNewTab: true),
            CreateAction::make(),
        ];
    }
}
