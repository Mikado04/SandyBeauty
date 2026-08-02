<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductVariant extends Model
{
    //
    protected $fillable = [
        'product_id', 'variant_code', 'variant_name', 'formulation',
        'specs', 'price_min', 'price_max', 'in_stock', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'specs'    => 'array',
            'in_stock' => 'boolean',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
