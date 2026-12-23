<?php

namespace Tests\Feature\Concerns;

use App\Enums\OrderStatus;
use App\Enums\TakeawayMode;
use App\Models\Order;
use App\Models\Takeaway;
use Illuminate\Support\Carbon;

trait InteractsWithTakeaways
{
    /**
     * Wednesday at 10:00 in the restaurant, which is open from 8:00 to 20:00.
     */
    private function travelToAnOpenMorning(): void
    {
        $this->travelTo($this->at('2026-03-04 10:00'));
    }

    private function at(string $localTime): Carbon
    {
        return Carbon::parse($localTime, config('ordering.timezone'))->utc();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function takeawayOrder(TakeawayMode $mode, OrderStatus $status, array $attributes = [], ?Takeaway $takeaway = null): Order
    {
        return Order::factory()->for($takeaway ?? Takeaway::factory()->create(['name' => 'Ana']))->create([
            'table_guest_id' => null,
            'number' => null,
            'takeaway_mode' => $mode,
            'status' => $status,
            'pickup_at' => $mode === TakeawayMode::OnRequest ? now()->addDays(3) : null,
            'total' => 5000,
            ...$attributes,
        ]);
    }
}
