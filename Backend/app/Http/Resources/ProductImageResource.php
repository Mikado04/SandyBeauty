<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductImageResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            // Exposé pour que le front d'administration puisse cibler une image
            // après l'avoir envoyée. `path` reste volontairement absent : le
            // contrat promet que le stockage est invisible du front.
            'id' => $this->id,
            'url' => $this->url,
            'alt' => $this->traduire('alt'),
            'is_primary' => $this->is_primary,
            'variant_id' => $this->product_variant_id,
        ];
    }
}
