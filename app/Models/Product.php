<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Product extends Model
{
    use HasUuids;

    protected $fillable = [
        'category_id',
        'brand_id',
        'name',
        'slug',
        'description',
        'abv',
        'volume_ml',
        'price',
        'strike_price',
        'stock',
        'is_cold_ready',
        'is_active',
        'sku',
    ];

    protected $casts = [
        'abv' => 'decimal:1',
        'price' => 'decimal:2',
        'strike_price' => 'decimal:2',
        'is_cold_ready' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('display_order', 'asc');
    }

    public function primaryImage(): HasMany
    {
        return $this->hasMany(ProductImage::class)->where('is_primary', true);
    }

    public function storeStocks(): HasMany
    {
        return $this->hasMany(StoreStock::class);
    }

    public function vibes(): BelongsToMany
    {
        return $this->belongsToMany(Vibe::class, 'product_vibes');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(ProductReview::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    protected static function booted(): void
    {
        static::saving(function ($product) {
            $product->slug = Str::slug($product->name);
        });
    }

    /**
     * Ambil harga jual produk untuk toko tertentu (fallback ke harga master product).
     */
    public function priceForStore(string $storeId): float
    {
        $storeStock = $this->relationLoaded('storeStocks')
            ? $this->storeStocks->firstWhere('store_id', $storeId)
            : $this->storeStocks()->where('store_id', $storeId)->first();

        if ($storeStock && $storeStock->price !== null) {
            return (float) $storeStock->price;
        }

        return (float) ($this->price ?? 0);
    }
}