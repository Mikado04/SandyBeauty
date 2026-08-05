<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductCollectionResource extends JsonResource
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
            'name' => $this->name,
            'slug' => $this->slug,
            'positioning' => $this->positioning,
            'packaging' => $this->packaging,
            'price_positioning' => $this->price_positioning,
            'categories_count' => $this->whenCounted('categories'),
        ];
    }
}
