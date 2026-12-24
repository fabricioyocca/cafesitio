<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use Filament\Facades\Filament;
use Filament\Http\Controllers\RedirectToTenantController;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;

/**
 * First stop in the orders panel. Whoever works in one branch today goes straight to it;
 * the rest choose, or are told that they have none.
 */
class BranchChooserController extends RedirectToTenantController
{
    public function __invoke(): RedirectResponse
    {
        $branches = $this->branches();

        return $branches->count() === 1
            ? redirect()->to(Filament::getUrl($branches->first()))
            : redirect()->route('filament.pedidos.branches');
    }

    public function show(): View
    {
        return view('filament.orders.branches', ['branches' => $this->branches(), 'user' => Filament::auth()->user()]);
    }

    /**
     * @return Collection<int, Branch>
     */
    private function branches(): Collection
    {
        return Filament::auth()->user()->getTenants(Filament::getCurrentPanel());
    }
}
