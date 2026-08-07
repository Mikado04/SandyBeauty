<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CategoryResource extends JsonResource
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
            'collection_id' => $this->collection_id,
            'name' => $this->traduire('name'),
            'slug' => $this->slug,
            'icon' => $this->icon,
            'products_count' => $this->products_count,

            'translations' => $this->when(
                $request->user('sanctum')?->isAdmin() ?? false,
                fn () => ['name' => $this->traductions('name')]
            ),
        ];
    }
}
