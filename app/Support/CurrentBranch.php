<?php

namespace App\Support;

use App\Models\Branch;
use Closure;
use Filament\Facades\Filament;

/**
 * The branch the request is about. In the orders panel it is the one in the address, which
 * Filament checks against the user. Customer pages take it from the table, the purchase or
 * the address. Console commands and Mercado Pago notifications work with every branch.
 */
class CurrentBranch
{
    private ?Branch $branch = null;

    private bool $isOverridden = false;

    public function get(): ?Branch
    {
        if ($this->isOverridden) {
            return $this->branch;
        }

        $tenant = Filament::getTenant();

        return $tenant instanceof Branch ? $tenant : null;
    }

    public function id(): ?int
    {
        return $this->get()?->id;
    }

    /**
     * Whether there should be a branch and there is none, so nothing may be shown.
     */
    public function isMissing(): bool
    {
        return ! $this->isOverridden
            && $this->get() === null
            && Filament::isServing()
            && Filament::getCurrentPanel()?->hasTenancy() === true;
    }

    /**
     * @template TReturn
     *
     * @param  Closure(): TReturn  $callback
     * @return TReturn
     */
    public function runFor(Branch $branch, Closure $callback): mixed
    {
        return $this->override($branch, $callback);
    }

    /**
     * Work with the data of every branch. Never use it with something the user asked for.
     *
     * @template TReturn
     *
     * @param  Closure(): TReturn  $callback
     * @return TReturn
     */
    public function runForAll(Closure $callback): mixed
    {
        return $this->override(null, $callback);
    }

    private function override(?Branch $branch, Closure $callback): mixed
    {
        $previous = [$this->branch, $this->isOverridden];
        [$this->branch, $this->isOverridden] = [$branch, true];

        try {
            return $callback();
        } finally {
            [$this->branch, $this->isOverridden] = $previous;
        }
    }
}
