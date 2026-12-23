<?php

namespace App\Http\Middleware;

use App\Models\DiningTable;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pages reached from a table's QR code. Inactive tables do not exist.
 */
class PrivateTablePage extends PrivatePage
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $table = $request->route('table');
        abort_unless($table instanceof DiningTable && $table->is_active, 404);

        return parent::handle($request, $next);
    }
}
