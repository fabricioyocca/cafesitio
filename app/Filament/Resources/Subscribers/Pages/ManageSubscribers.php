<?php

namespace App\Filament\Resources\Subscribers\Pages;

use App\Filament\Resources\Subscribers\SubscriberResource;
use App\Models\Subscriber;
use Filament\Actions\Action;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ManageSubscribers extends ManageRecords
{
    protected static string $resource = SubscriberResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('exportCsv')
                ->label('Exportar CSV')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->action(fn (): StreamedResponse => self::exportCsv()),
        ];
    }

    /**
     * Stream every subscriber as CSV (UTF-8 with BOM so spreadsheets open accents correctly).
     */
    public static function exportCsv(): StreamedResponse
    {
        return response()->streamDownload(function (): void {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['email', 'fecha_suscripcion'], escape: '');

            Subscriber::query()->orderBy('created_at')->lazy()->each(function (Subscriber $subscriber) use ($output): void {
                fputcsv($output, [self::sanitizeCell($subscriber->email), $subscriber->created_at?->format('Y-m-d H:i')], escape: '');
            });

            fclose($output);
        }, 'suscriptores-manina-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Neutralise spreadsheet formula injection.
     */
    private static function sanitizeCell(string $value): string
    {
        return in_array($value[0] ?? '', ['=', '+', '-', '@'], true) ? "'".$value : $value;
    }
}
