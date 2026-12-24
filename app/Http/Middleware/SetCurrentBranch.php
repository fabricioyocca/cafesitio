<?php

namespace App\Http\Middleware;

use App\Models\Branch;
use App\Models\DiningTable;
use App\Models\Takeaway;
use App\Support\CurrentBranch;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

/**
 * Customer pages belong to the branch of their table, of their purchase, or the one in the
 * address. Everything they read or save from here on is of that branch.
 */
class SetCurrentBranch
{
    public function __construct(private CurrentBranch $currentBranch) {}

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $route = $request->route();
        $origin = $route->parameter('table') ?? $route->parameter('takeaway');

        $branch = $origin instanceof DiningTable || $origin instanceof Takeaway
            ? $origin->branch
            : Branch::query()->public()->firstWhere('slug', (string) $route->parameter('branch'));

        abort_if($branch === null, 404);

        // Controllers do not need it, and links to other pages of the branch fill it in.
        $route->forgetParameter('branch');
        URL::defaults(['branch' => $branch->slug]);

        return $this->currentBranch->runFor($branch, fn (): Response => $next($request));
    }
}
