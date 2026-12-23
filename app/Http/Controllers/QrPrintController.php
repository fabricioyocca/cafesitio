<?php

namespace App\Http\Controllers;

use App\Models\DiningTable;
use App\Services\QrCodeGenerator;
use Illuminate\Contracts\View\View;

/**
 * Printable QR cards. The routes are registered inside the admin panel, so only
 * administrators can reach them.
 */
class QrPrintController extends Controller
{
    public function __construct(private QrCodeGenerator $qrCodes) {}

    /**
     * Cards for every active table.
     */
    public function tables(): View
    {
        $cards = DiningTable::query()
            ->active()
            ->orderBy('number')
            ->get()
            ->map(fn (DiningTable $table): array => $this->tableCard($table))
            ->all();

        return $this->print($cards);
    }

    public function table(DiningTable $table): View
    {
        return $this->print([$this->tableCard($table)]);
    }

    /**
     * Card for the general menu, which does not belong to any table.
     */
    public function menu(): View
    {
        return $this->print([$this->card('Carta', 'Cocina y café', 'Escaneá para ver la carta', route('menu'))]);
    }

    /**
     * @param  list<array{title: string, subtitle: string, hint: string, url: string, qr: string}>  $cards
     */
    private function print(array $cards): View
    {
        return view('admin.qr-print', [
            'cards' => $cards,
            'isPublicAddress' => request()->isSecure(),
            'host' => request()->getSchemeAndHttpHost(),
        ]);
    }

    /**
     * @return array{title: string, subtitle: string, hint: string, url: string, qr: string}
     */
    private function tableCard(DiningTable $table): array
    {
        return $this->card($table->name(), $table->sector, 'Escaneá para ver la carta de tu mesa', $table->menuUrl());
    }

    /**
     * @return array{title: string, subtitle: string, hint: string, url: string, qr: string}
     */
    private function card(string $title, string $subtitle, string $hint, string $url): array
    {
        return [
            'title' => $title,
            'subtitle' => $subtitle,
            'hint' => $hint,
            'url' => $url,
            'qr' => $this->qrCodes->dataUri($url),
        ];
    }
}
