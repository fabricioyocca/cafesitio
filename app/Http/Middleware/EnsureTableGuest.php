<?php

namespace App\Http\Middleware;

use App\Models\TableGuest;
use App\Services\TableAccess;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Only lets through customers who joined the table with its code. Controllers get
 * them with EnsureTableGuest::guest(), never from an identifier in the request.
 */
class EnsureTableGuest
{
    private const ATTRIBUTE = 'tableGuest';

    public function __construct(private TableAccess $access) {}

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $table = $request->route('table');
        $guest = $this->access->guest($request, $table);

        if (! $guest) {
            return redirect()
                ->route('table.menu', ['table' => $table->token])
                ->with('table_notice', 'Ingresá el código de la mesa para hacer tu pedido.');
        }

        $request->attributes->set(self::ATTRIBUTE, $guest);

        return $next($request);
    }

    public static function guest(Request $request): TableGuest
    {
        return $request->attributes->get(self::ATTRIBUTE);
    }
}
