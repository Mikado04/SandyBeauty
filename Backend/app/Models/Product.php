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
    
    use Concerns\HasTranslations;

    protected $fillable = [
        'category_id', 'code', 'slug', 'name', 'name_es', 'format', 'pao_months', 'price_min', 'price_max', 'price', 'price_currency', 'positioning', 'positioning_es', 'description', 'description_es', 'in_stock', 'stock_quantity', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'pao_months' => 'integer',
            'in_stock' => 'boolean',
            'price' => 'decimal:2',
            'stock_quantity' => 'integer',
        ];
    }

    /**
     * Vendable en ligne : un prix unitaire est indispensable, la fourchette
     * price_min / price_max ne suffit pas à établir une ligne de commande.
     *
     * Exposé au front (`orderable`) pour qu'il n'ait pas à réimplémenter la règle :
     * une logique dupliquée côté client finirait par diverger de celle du serveur,
     * et le client verrait un bouton actif sur un article que l'API refuse.
     */
    public function estCommandable(): bool
    {
        if ($this->price === null || ! $this->in_stock) {
            return false;
        }

        return $this->stock_quantity === null || $this->stock_quantity > 0;
    }

    /**
     * product_images.product_id est en cascadeOnDelete : la base efface les
     * lignes sans qu'aucun événement Eloquent ne se déclenche, ce qui laisserait
     * les fichiers orphelins sur le disque. On supprime donc les images une à
     * une pour que leur propre hook de nettoyage s'exécute.
     */
    protected static function booted(): void
    {
        static::deleting(function (Product $product): void {
            $product->images()->each(fn (ProductImage $image) => $image->delete());
        });
    }

    /**
     * Accepte l'identifiant ou le slug dans les URLs : `/products/12` comme
     * `/products/gel-facial-sandy-natur`.
     *
     * On choisit la colonne selon la forme de la valeur au lieu d'interroger les
     * deux : `where('id', 'gel-facial')` forcerait un transtypage côté SQL et
     * n'utiliserait aucun index. Les deux colonnes sont uniques et indexées.
     *
     * Conséquence assumée : un slug purement numérique serait lu comme un id.
     * Les slugs étant dérivés des noms de produits, le cas ne se présente pas.
     */
    public function resolveRouteBinding($value, $field = null)
    {
        if ($field !== null) {
            return $this->where($field, $value)->firstOrFail();
        }

        return $this->where(is_numeric($value) ? 'id' : 'slug', $value)->firstOrFail();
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
