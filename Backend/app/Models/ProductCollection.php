<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductCollection extends Model
{
    /** @use HasFactory<\Database\Factories\ProductCollectionFactory> */
    use HasFactory;

    protected $table = 'collections';

    use Concerns\HasTranslations;

    protected $fillable = [
        'name',
        'name_es',
        'slug',
        'positioning',
        'positioning_es',
        'packaging',
        'packaging_es',
        'price_positioning',
        'price_positioning_es',
        'sort_order',
    ];

    public function categories(): HasMany 
    {
        return $this->hasMany(Category::class, 'collection_id');
    }
}
