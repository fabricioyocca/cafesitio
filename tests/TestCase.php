<?php

namespace Tests;

use App\Models\Branch;
use Database\Factories\BranchFactory;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Branch the factories use when a test does not say otherwise.
     */
    protected function branch(): Branch
    {
        return Branch::query()->findOrFail(BranchFactory::sharedId());
    }

    /**
     * Address in the orders panel of a branch.
     */
    protected function ordersUrl(string $path = '', ?Branch $branch = null): string
    {
        return rtrim('/pedidos/'.($branch ?? $this->branch())->slug.'/'.$path, '/');
    }

    /**
     * Test the components of the orders panel as if they were open in a branch.
     */
    protected function enterOrdersPanel(?Branch $branch = null): void
    {
        Filament::setCurrentPanel('pedidos');
        Filament::setTenant($branch ?? $this->branch(), isQuiet: true);
        Filament::bootCurrentPanel();
    }
}
