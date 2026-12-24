<?php

namespace App\Services;

use App\Models\Takeaway;
use App\Support\CurrentBranch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;

/**
 * Finds the cart of whoever is ordering to take away, kept by a secret in a cookie.
 */
class TakeawayAccess
{
    public const COOKIE = 'manina_llevar';

    private const COOKIE_MINUTES = 60 * 24;

    private const TOKEN_LENGTH = 40;

    public function __construct(private CurrentBranch $currentBranch) {}

    public function isAccepting(): bool
    {
        return (bool) $this->currentBranch->get()?->accepts_takeaway;
    }

    /**
     * Cart that was not placed yet in this branch. Choosing another branch starts a new one,
     * because what each of them has available may be different.
     */
    public function draft(Request $request): ?Takeaway
    {
        $token = $request->cookie(self::COOKIE);

        return is_string($token) && $token !== ''
            ? Takeaway::query()->where('token', $token)->whereNull('placed_at')->first()
            : null;
    }

    public function draftOrCreate(Request $request): Takeaway
    {
        $draft = $this->draft($request);

        if ($draft) {
            return $draft;
        }

        $draft = Takeaway::query()->create(['token' => Str::random(self::TOKEN_LENGTH), 'cart' => []]);

        Cookie::queue(Cookie::make(
            name: self::COOKIE,
            value: $draft->token,
            minutes: self::COOKIE_MINUTES,
            secure: $request->isSecure(),
            httpOnly: true,
            sameSite: 'lax',
        ));

        return $draft;
    }
}
