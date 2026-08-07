<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    /** @use HasFactory<\Database\Factories\CategoryFactory> */
    use HasFactory;

    use Concerns\HasTranslations;

    protected $fillable = [
        'collection_id',
        'name',
        'name_es',
        'slug',
        'icon',
        'products_count',
        'sort_order'
    ];

    public function collection(): BelongsTo
    {
        return $this->belongsTo(ProductCollection::class, 'collection_id');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
