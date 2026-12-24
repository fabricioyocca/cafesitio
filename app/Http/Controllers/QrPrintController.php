<?php

namespace App\Http\Controllers;

use App\Models\DiningTable;
use App\Services\QrCodeGenerator;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Printable QR cards, for administrators and for the manager of each branch. The routes are
 * registered inside both panels.
 */
class QrPrintController extends Controller
{
    public function __construct(private QrCodeGenerator $qrCodes) {}

    /**
     * Cards for every active table.
     */
    public function tables(): View
    {
        Gate::authorize('viewAny', DiningTable::class);

        $cards = DiningTable::query()
            ->active()
            ->with('branch')
            ->orderBy('branch_id')
            ->orderBy('number')
            ->get()
            ->map(fn (DiningTable $table): array => $this->tableCard($table))
            ->all();

        return $this->print($cards);
    }

    /**
     * The table is looked up here, and not by the route, so in the panel of a branch only
     * its own tables are found.
     */
    public function table(Request $request): View
    {
        $table = DiningTable::query()->findOrFail($request->route('table'));
        Gate::authorize('view', $table);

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
        return $this->card($table->name(), "{$table->branch->name} · {$table->sector}", 'Escaneá para ver la carta de tu mesa', $table->menuUrl());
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
