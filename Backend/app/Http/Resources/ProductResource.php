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
            'name' => $this->name,
            'format' => $this->format,
            'pao_months' => $this->pao_months,
            'positioning' => $this->positioning,
            'description' => $this->description,
            'in_stock' => $this->in_stock,

            'price' => [
                'min' => $this->price_min === null ? null : (float) $this->price_min,
                'max' => $this->price_max === null ? null : (float) $this->price_max,
                'currency' => $this->price_currency,
            ],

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
