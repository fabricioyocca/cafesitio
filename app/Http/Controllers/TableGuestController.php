<?php

namespace App\Http\Controllers;

use App\Http\Requests\JoinTableRequest;
use App\Models\DiningTable;
use App\Services\TableAccess;
use Illuminate\Http\RedirectResponse;

class TableGuestController extends Controller
{
    /**
     * Open a tab for the customer. Someone who already joined keeps the one they have.
     */
    public function store(JoinTableRequest $request, DiningTable $table, TableAccess $access): RedirectResponse
    {
        if (! $access->guest($request, $table)) {
            $access->join($table, $request->validated('code'), $request->validated('name'), $request);
        }

        return redirect()->route('table.menu', ['table' => $table->token]);
    }
}
