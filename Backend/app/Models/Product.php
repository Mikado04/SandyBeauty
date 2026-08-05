<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Product extends Model
{
    //

    use HasFactory;
    
    protected $fillable = [
        'category_id', 'code', 'slug', 'name', 'format', 'pao_months', 'price_min', 'price_max', 'price_currency', 'positioning', 'description', 'in_stock', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'pao_months' => 'integer',
            'in_stock' => 'boolean'
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)
        ->orderBy('sort_order')
        ->chaperone();
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)
        ->orderByDesc('is_primary')
        ->orderBy('sort_order');
    }
    public function primaryImage(): HasOne
    {
        return $this->hasOne(ProductImage::class)
        ->orderByDesc('is_primary')
        ->orderBy('sort_order');
    }

    
}
