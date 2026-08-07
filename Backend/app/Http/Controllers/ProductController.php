<?php

namespace App\Http\Controllers;

use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    //
    public function index(Request $request)
    {

        $filters = $request->validate([
            'collection' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:255'],
            'q' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $products = Product::query()
            ->with(['category.collection', 'primaryImage'])
            ->withCount('variants')
            ->when(
                $filters['category'] ?? null,
                fn($query, $slug) => $query->whereRelation('category', 'slug', $slug)
            )
            ->when(
                $filters['collection'] ?? null,
                fn($query, $slug) => $query->whereRelation('category.collection', 'slug', $slug)

            )
            ->when(
                $filters['q'] ?? null,
                // La recherche couvre les deux langues, quelle que soit celle
                // demandee : une cliente qui tape « serum » doit trouver la
                // fiche meme si seul le nom francais contient le mot.
                fn ($query, $term) => $query->where(fn ($sub) => $sub
                    ->where('name', 'like', "%{$term}%")
                    ->orWhere('name_es', 'like', "%{$term}%")
                    ->orWhere('code', 'like', "%{$term}%")
                    ->orWhere('positioning', 'like', "%{$term}%")
                    ->orWhere('positioning_es', 'like', "%{$term}%"))
            )
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate($filters['per_page'] ?? 24)
            ->withQueryString();

            return ProductResource::collection($products);
    }

    public function show(Product $product): ProductResource
    {
        $product
            ->load(['category.collection', 'primaryImage', 'images', 'variants'])
            ->loadCount('variants');

        return ProductResource::make($product);
    }
}
