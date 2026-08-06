<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderItemResource extends JsonResource
{
    /**
     * Une ligne se lit entièrement dans son instantané.
     *
     * `product_name`, `product_code`, `variant_name` et `unit_price` sont ceux du
     * moment de la commande : ils ne changent pas si le catalogue change. Les
     * identifiants ne servent qu'à proposer un lien vers la fiche, et valent
     * `null` si l'article a été retiré depuis.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'           => $this->id,
            'product_name' => $this->product_name,
            'product_code' => $this->product_code,
            'variant_name' => $this->variant_name,

            'unit_price' => (float) $this->unit_price,
            'quantity'   => $this->quantity,
            'line_total' => (float) $this->line_total,

            'product_id' => $this->product_id,
            'variant_id' => $this->product_variant_id,
            // Dit au front s'il peut proposer un lien vers la fiche produit.
            'still_in_catalogue' => $this->product_id !== null,
        ];
    }
}
