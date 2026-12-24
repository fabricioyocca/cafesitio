<?php

namespace App\Models;

use App\Models\Concerns\FlushesSiteContent;
use App\Models\Concerns\HasPickupHours;
use Database\Factories\BranchFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One of the restaurants. The menu belongs to the brand; tables, orders, money and staff
 * belong to a branch.
 */
#[Fillable(['name', 'slug', 'is_public', 'sort_order', 'address', 'city', 'phone', 'whatsapp', 'map_query', 'accepts_takeaway', 'pickup_hours', 'closed_dates'])]
class Branch extends Model
{
    /** @use HasFactory<BranchFactory> */
    use FlushesSiteContent, HasFactory, HasPickupHours;

    /** Words that already mean something in the addresses where the branch appears. */
    public const RESERVED_SLUGS = ['login', 'logout', 'elegir', 'compra'];

    /** @var array<string, mixed> */
    protected $attributes = [
        'is_public' => false,
        'accepts_takeaway' => true,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_public' => 'boolean',
            'accepts_takeaway' => 'boolean',
            'pickup_hours' => 'array',
            'closed_dates' => 'array',
        ];
    }

    /**
     * Branches customers can see.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function public(Builder $query): void
    {
        $query->where('is_public', true)->orderBy('sort_order')->orderBy('name');
    }

    /**
     * @return HasMany<DiningTable, $this>
     */
    public function diningTables(): HasMany
    {
        return $this->hasMany(DiningTable::class);
    }

    /**
     * @return HasMany<BranchAssignment, $this>
     */
    public function assignments(): HasMany
    {
        return $this->hasMany(BranchAssignment::class);
    }

    /**
     * Address in one line, for tickets and lists.
     */
    public function fullAddress(): string
    {
        return implode(', ', array_filter([$this->address, $this->city]));
    }

    /**
     * Whether nothing was ever recorded in it, so it can be deleted without losing history.
     */
    public function isUnused(): bool
    {
        return ! $this->diningTables()->exists()
            && ! $this->hasMany(Takeaway::class)->exists()
            && ! $this->hasMany(CashRegister::class)->exists();
    }
}
