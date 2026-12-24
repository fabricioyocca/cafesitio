<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use Database\Factories\DiningTableFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

/**
 * A physical table. Its QR code points to a URL with an unguessable token, so
 * a table cannot be reached by changing a number in the address.
 */
#[Fillable(['branch_id', 'number', 'sector', 'is_active'])]
#[Hidden(['token'])]
class DiningTable extends Model
{
    /** @use HasFactory<DiningTableFactory> */
    use BelongsToBranch, HasFactory;

    private const TOKEN_LENGTH = 24;

    protected static function booted(): void
    {
        static::creating(function (DiningTable $table): void {
            $table->token ??= self::newToken();
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<TableSession, $this>
     */
    public function sessions(): HasMany
    {
        return $this->hasMany(TableSession::class);
    }

    /**
     * The group of customers using the table right now.
     *
     * @return HasOne<TableSession, $this>
     */
    public function openSession(): HasOne
    {
        return $this->hasOne(TableSession::class)->where('is_open', true);
    }

    /**
     * @param  Builder<DiningTable>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * Give the table a new token. Any QR code printed before stops working.
     */
    public function regenerateToken(): void
    {
        $this->token = self::newToken();
        $this->save();
    }

    public function name(): string
    {
        return "Mesa {$this->number}";
    }

    public function menuUrl(): string
    {
        return route('table.menu', ['table' => $this->token]);
    }

    private static function newToken(): string
    {
        return Str::random(self::TOKEN_LENGTH);
    }
}
