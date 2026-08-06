<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'        => $this->id,
            'reference' => $this->reference,

            // Le libellé accompagne le code : le front n'a pas à maintenir sa
            // propre table de traduction des statuts, qui divergerait du serveur.
            'status'       => $this->status->value,
            'status_label' => $this->status->label(),
            'is_final'     => $this->status->estFinal(),

            'total'    => (float) $this->total,
            'currency' => $this->currency,

            'customer' => [
                'name'  => $this->customer_name,
                'phone' => $this->customer_phone,
                'email' => $this->customer_email,
            ],
            'delivery_address' => $this->delivery_address,
            'notes'            => $this->notes,

            'items'       => OrderItemResource::collection($this->whenLoaded('items')),
            'items_count' => $this->whenCounted('items'),

            'placed_at'    => $this->created_at?->toIso8601ZuluString(),
            'confirmed_at' => $this->confirmed_at?->toIso8601ZuluString(),
            'cancelled_at' => $this->cancelled_at?->toIso8601ZuluString(),
        ];
    }
}
