<?php

namespace App\Http\Controllers;

use App\Enums\TableCallType;
use App\Http\Middleware\EnsureTableGuest;
use App\Models\DiningTable;
use App\Models\TableSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class TableCallController extends Controller
{
    /**
     * Ask for the waiter or the bill. Repeating it while nobody came changes nothing.
     */
    public function store(Request $request, DiningTable $table): RedirectResponse
    {
        $type = TableCallType::from($request->validate(['type' => ['required', Rule::enum(TableCallType::class)]])['type']);
        $guest = EnsureTableGuest::guest($request);

        DB::transaction(function () use ($guest, $type): void {
            $session = TableSession::query()->lockForUpdate()->findOrFail($guest->table_session_id);

            if ($session->is_open && $session->pendingCalls()->where('type', $type)->doesntExist()) {
                $session->pendingCalls()->create(['table_guest_id' => $guest->id, 'type' => $type]);
            }
        });

        return back(fallback: route('table.menu', ['table' => $table->token]))->withFragment('avisar');
    }
}
