<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'slug' => $this->slug,
            // Champs traduits : le serveur sert la langue demandée (?lang= ou
            // Accept-Language) et se rabat sur l'autre si elle n'est pas saisie.
            'name' => $this->traduire('name'),
            'format' => $this->format,
            'pao_months' => $this->pao_months,
            'positioning' => $this->traduire('positioning'),
            'description' => $this->traduire('description'),
            'in_stock' => $this->in_stock,

            'price' => [
                // min / max : fourchette d'affichage du catalogue.
                'min' => $this->price_min === null ? null : (float) $this->price_min,
                'max' => $this->price_max === null ? null : (float) $this->price_max,
                // current : prix unitaire de vente, le seul qui part au panier.
                // null signifie « pas vendable en ligne ».
                'current' => $this->price === null ? null : (float) $this->price,
                'currency' => $this->price_currency,
            ],

            // Règle de commandabilité calculée par le serveur, pour que le front
            // n'ait pas à la réimplémenter : une logique dupliquée finirait par
            // diverger, et un bouton « ajouter » s'activerait sur un article que
            // l'API refuse. Voir Product::estCommandable().
            'orderable' => $this->estCommandable(),

            // Les quantités restent réservées à l'administration : publier son
            // inventaire renseignerait la concurrence sur les volumes écoulés.
            //
            // `user('sanctum')` et non `user()` : cette ressource est servie aussi
            // par les routes publiques, où le middleware auth:sanctum ne tourne
            // pas. Le garde par défaut y est `web`, qui ignore le jeton Bearer —
            // un administrateur n'aurait donc jamais vu ce champ.
            'stock_quantity' => $this->when(
                $request->user('sanctum')?->isAdmin() ?? false,
                fn () => $this->stock_quantity
            ),

            // Valeurs brutes des deux langues, sans repli, pour l'administration.
            // Indispensable : un formulaire alimente par les champs traduits
            // afficherait le francais la ou l'espagnol manque, et l'enregistrerait
            // comme traduction espagnole au premier envoi.
            'translations' => $this->when(
                $request->user('sanctum')?->isAdmin() ?? false,
                fn () => [
                    'name'        => $this->traductions('name'),
                    'positioning' => $this->traductions('positioning'),
                    'description' => $this->traductions('description'),
                ]
            ),

            'image' => $this->whenLoaded('primaryImage', fn() => [
                'url' => $this->primaryImage->url,
                'alt' => $this->primaryImage->alt,
            ]),

            'category' => $this->whenLoaded('category', fn() => [
                'id' => $this->category->id,
                'name' => $this->category->name,
                'slug' => $this->category->slug,
            ]),

            'collection' => $this->whenLoaded('category', fn() =>
                $this->category->collection ? [
                    'id' => $this->category->collection->id,
                    'name' => $this->category->collection->name,
                    'slug' => $this->category->collection->slug,
                ] : null),

            'variants_count' => $this->whenCounted('variants'),

            'images' => ProductImageResource::collection($this->whenLoaded('images')),
            'variants' => ProductVariantResource::collection($this->whenLoaded('variants')),


        ];
    }
}
