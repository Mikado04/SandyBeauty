<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductVariant extends Model
{
    /** @use HasFactory<\Database\Factories\ProductVariantFactory> */
    use HasFactory;

    use Concerns\HasTranslations;

    protected $fillable = [
        'product_id', 'variant_code', 'variant_name', 'variant_name_es', 'formulation', 'formulation_es',
        'specs', 'specs_es', 'price_min', 'price_max', 'price', 'in_stock', 'stock_quantity', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'specs'          => 'array',
            'specs_es'       => 'array',
            'in_stock'       => 'boolean',
            'price'          => 'decimal:2',
            'stock_quantity' => 'integer',
        ];
    }

    /**
     * Prix unitaire applicable : celui de la variante, sinon celui du produit.
     *
     * Une déclinaison sans prix propre se vend au tarif de son produit — c'est le
     * cas courant quand les variantes ne diffèrent que par le parfum ou la teinte.
     */
    public function prixUnitaire(): ?string
    {
        return $this->price ?? $this->product?->price;
    }

    public function estCommandable(): bool
    {
        if ($this->prixUnitaire() === null || ! $this->in_stock) {
            return false;
        }

        return $this->stock_quantity === null || $this->stock_quantity > 0;
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
