<?php

namespace App\Filament\Orders\Concerns;

use App\Models\TableCall;
use App\Models\TableSession;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;

/**
 * Plays a sound on the page when a table calls. The kitchen is not disturbed.
 */
trait NoticesTableCalls
{
    #[Locked]
    public int $lastCallId = 0;

    public function mountNoticesTableCalls(): void
    {
        $this->lastCallId = (int) TableCall::query()->max('id');
    }

    /**
     * Called every few seconds by the page.
     */
    protected function noticeTableCalls(): void
    {
        $newest = (int) $this->pendingCalls()->max('id');

        if ($newest > $this->lastCallId) {
            $this->lastCallId = $newest;
            $this->dispatch('order-alert');
        }
    }

    /**
     * @return Collection<int, TableCall>
     */
    protected function pendingCalls(): Collection
    {
        return Gate::allows('attendCalls', TableSession::class)
            ? TableCall::query()->pending()->with(['session.table', 'guest'])->orderBy('id')->get()
            : new Collection;
    }
}
