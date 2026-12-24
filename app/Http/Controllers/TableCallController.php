<?php

namespace App\Http\Controllers;

use App\Http\Middleware\EnsureTableGuest;
use App\Http\Requests\CallStaffRequest;
use App\Models\DiningTable;
use App\Models\TableSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class TableCallController extends Controller
{
    /**
     * Ask for the waiter or the bill. Repeating it while nobody came changes nothing.
     */
    public function store(CallStaffRequest $request, DiningTable $table): RedirectResponse
    {
        $call = $request->validated();
        $guest = EnsureTableGuest::guest($request);

        DB::transaction(function () use ($guest, $call): void {
            $session = TableSession::query()->lockForUpdate()->findOrFail($guest->table_session_id);

            if ($session->is_open && $session->pendingCalls()->where('type', $call['type'])->doesntExist()) {
                $session->pendingCalls()->create([...$call, 'table_guest_id' => $guest->id]);
            }
        });

        return back(fallback: route('table.menu', ['table' => $table->token]))->withFragment('avisar');
    }
}
