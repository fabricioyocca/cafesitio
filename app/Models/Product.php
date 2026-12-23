<?php

namespace App\Models;

use App\Enums\ProductOptionType;
use App\Enums\TakeawayMode;
use App\Models\Concerns\FlushesSiteContent;
use App\Models\Concerns\HasManagedImages;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['product_category_id', 'name', 'description', 'price', 'image', 'image_alt', 'is_featured', 'is_active', 'sort_order', 'takeaway_mode'])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use FlushesSiteContent, HasFactory, HasManagedImages;

    /** @var array<string, string> */
    protected $attributes = [
        'takeaway_mode' => 'prepaid',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'takeaway_mode' => TakeawayMode::class,
        ];
    }

    /**
     * @return BelongsTo<ProductCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'product_category_id');
    }

    /**
     * @return HasMany<ProductOption, $this>
     */
    public function options(): HasMany
    {
        return $this->hasMany(ProductOption::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Ingredients the customer can ask to leave out.
     *
     * @return HasMany<ProductOption, $this>
     */
    public function removableIngredients(): HasMany
    {
        return $this->options()->withAttributes(['type' => ProductOptionType::Removable]);
    }

    /**
     * @return HasMany<ProductOption, $this>
     */
    public function extras(): HasMany
    {
        return $this->options()->withAttributes(['type' => ProductOptionType::Extra]);
    }

    /**
     * @param  Builder<Product>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }
}
