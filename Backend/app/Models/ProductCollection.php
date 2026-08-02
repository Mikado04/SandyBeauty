<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductCollection extends Model
{
    //
    protected $table = 'collections';

    protected $fillable = [
        'name',
        'slug',
        'positioning',
        'packaging',
        'price_positioning',
        'sort_order',
    ];

    public function categories(): HasMany 
    {
        return $this->hasMany(Category::class, 'collection_id');
    }
}
