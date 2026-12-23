<?php

namespace App\Services;

use App\Models\DiningTable;
use App\Models\TableGuest;
use App\Models\TableSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Decides who can order from a table. A customer proves they are there with the code
 * given by the staff, and from then on is recognised by a secret kept in a cookie.
 */
class TableAccess
{
    public const COOKIE = 'manina_mesa';

    private const COOKIE_MINUTES = 60 * 12;

    private const TOKEN_LENGTH = 40;

    /**
     * Open a private tab for the customer and leave its secret in their browser.
     *
     * @throws ValidationException
     */
    public function join(DiningTable $table, string $code, string $name, Request $request): TableGuest
    {
        $session = $table->openSession()->first();

        if (! $session) {
            throw ValidationException::withMessages([
                'code' => "La {$table->name()} todavía no está abierta. Pedile al personal que la abra y te dé el código.",
            ]);
        }

        $this->countAttempt($session, $request->ip());

        if (! hash_equals($session->code, $code)) {
            throw ValidationException::withMessages([
                'code' => "Ese no es el código de la {$table->name()}. Revisalo con el personal.",
            ]);
        }

        $this->forgetAttempt($session, $request->ip());

        $token = Str::random(self::TOKEN_LENGTH);
        $guest = $session->guests()->create(['name' => $name, 'token_hash' => $this->hash($token)]);

        Cookie::queue(Cookie::make(
            name: self::COOKIE,
            value: $token,
            minutes: self::COOKIE_MINUTES,
            secure: $request->isSecure(),
            httpOnly: true,
            sameSite: 'lax',
        ));

        return $guest;
    }

    /**
     * The customer behind the request, only while the session of this table stays open.
     */
    public function guest(Request $request, DiningTable $table): ?TableGuest
    {
        $token = $request->cookie(self::COOKIE);

        if (! is_string($token) || $token === '') {
            return null;
        }

        return TableGuest::query()
            ->where('token_hash', $this->hash($token))
            ->whereHas('session', fn ($query) => $query->whereBelongsTo($table, 'table')->where('is_open', true))
            ->first();
    }

    /**
     * Whether nobody else can join because of failed attempts. A new code lifts the block.
     */
    public function isBlocked(DiningTable $table): bool
    {
        return $table->openSession !== null
            && RateLimiter::tooManyAttempts($this->attemptsKey($table->openSession), config('ordering.join_attempts.per_table') + 1);
    }

    /**
     * Count the attempt before checking the code, so parallel requests cannot get extra tries.
     *
     * @throws ValidationException
     */
    private function countAttempt(TableSession $session, ?string $address): void
    {
        $limits = config('ordering.join_attempts');
        $seconds = $limits['block_minutes'] * 60;

        $isAllowed = RateLimiter::hit($this->attemptsKey($session).":{$address}", $seconds) <= $limits['per_address']
            && RateLimiter::hit($this->attemptsKey($session), $seconds) <= $limits['per_table'];

        if (! $isAllowed) {
            throw ValidationException::withMessages([
                'code' => 'Hubo demasiados intentos. Pedile un código nuevo al personal o probá en unos minutos.',
            ]);
        }
    }

    /**
     * Correct codes do not count as failed attempts.
     */
    private function forgetAttempt(TableSession $session, ?string $address): void
    {
        $seconds = config('ordering.join_attempts.block_minutes') * 60;

        RateLimiter::decrement($this->attemptsKey($session).":{$address}", $seconds);
        RateLimiter::decrement($this->attemptsKey($session), $seconds);
    }

    /**
     * The key depends on the current code, so attempts start from zero when it changes.
     */
    private function attemptsKey(TableSession $session): string
    {
        return "table-join:{$session->id}:{$session->code}";
    }

    private function hash(string $token): string
    {
        return hash('sha256', $token);
    }
}
