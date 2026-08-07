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
            'name' => $this->traduire('name'),
            'slug' => $this->slug,
            'positioning' => $this->traduire('positioning'),
            'packaging' => $this->traduire('packaging'),
            'price_positioning' => $this->traduire('price_positioning'),
            'categories_count' => $this->whenCounted('categories'),

            'translations' => $this->when(
                $request->user('sanctum')?->isAdmin() ?? false,
                fn () => [
                    'name'              => $this->traductions('name'),
                    'positioning'       => $this->traductions('positioning'),
                    'packaging'         => $this->traductions('packaging'),
                    'price_positioning' => $this->traductions('price_positioning'),
                ]
            ),
        ];
    }
}
