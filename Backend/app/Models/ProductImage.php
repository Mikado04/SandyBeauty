<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class ProductImage extends Model
{
    /** @use HasFactory<\Database\Factories\ProductImageFactory> */
    use HasFactory;

    use Concerns\HasTranslations;

    protected $fillable = [
        'product_id', 'product_variant_id', 'path', 'alt', 'alt_es', 'is_primary', 'sort_order',
    ];

    protected function casts(): array
    {
        return ['is_primary' => 'boolean'];
    }

    /**
     * Le fichier suit la ligne.
     *
     * Placé ici et non dans le contrôleur pour que tout chemin de suppression
     * nettoie le disque — y compris la suppression en cascade d'un produit.
     */
    protected static function booted(): void
    {
        static::deleting(function (ProductImage $image): void {
            // Un chemin externe (http…) ne correspond à aucun fichier local.
            if (! str_starts_with($image->path, 'http')) {
                Storage::disk('public')->delete($image->path);
            }
        });
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function getUrlAttribute(): string
    {
        return str_starts_with($this->path, 'http')
            ? $this->path
            : Storage::disk('public')->url($this->path);
    }
}
