<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductVariantResource extends JsonResource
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
            'variant_code' => $this->variant_code,
            'variant_name' => $this->variant_name,
            'formulation' => $this->formulation,
            'in_stock' => $this->in_stock,
            'specs' => $this->specs ?? [],

            'price' => [
                'min' => $this->price_min === null ? null : (float) $this->price_min,
                'max' => $this->price_max === null ? null : (float) $this->price_max,
                // Prix unitaire applicable : celui de la déclinaison, à défaut
                // celui du produit. Voir ProductVariant::prixUnitaire().
                'current' => $this->prixUnitaire() === null ? null : (float) $this->prixUnitaire(),
                // Une déclinaison n'a pas de devise propre, elle hérite du produit.
                'currency' => $this->product->price_currency,
            ],

            'orderable' => $this->estCommandable(),

            // `user('sanctum')` : la fiche produit publique ne fait pas tourner
            // auth:sanctum, le garde par défaut y ignorerait le jeton Bearer.
            'stock_quantity' => $this->when(
                $request->user('sanctum')?->isAdmin() ?? false,
                fn () => $this->stock_quantity
            ),
        ];
    }
}
