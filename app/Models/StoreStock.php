<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StoreStock extends Model
{
    protected $fillable = [
        'store_id',
        'product_id',
        'price',
        'strike_price',
        'stock',
        'cold_stock',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'strike_price' => 'decimal:2',
    ];

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Harga jual efektif di cabang: pakai harga store_stock jika terisi,
     * jika null fallback ke harga master product.
     */
    public function getEffectivePriceAttribute(): float
    {
        if ($this->price !== null) {
            return (float) $this->price;
        }

        return (float) ($this->product?->price ?? 0);
    }

    /**
     * Harga coret efektif di cabang: pakai strike_price store_stock jika terisi,
     * jika null fallback ke strike_price master product.
     */
    public function getEffectiveStrikePriceAttribute(): ?float
    {
        if ($this->strike_price !== null) {
            return (float) $this->strike_price;
        }

        $productStrike = $this->product?->strike_price;

        return $productStrike !== null ? (float) $productStrike : null;
    }
}