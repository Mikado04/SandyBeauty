<?php

namespace App\Http\Controllers;

use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    //

    public function index(Request $request)
    {
        $filters = $request->validate([
            'collection' => ['nullable', 'string', 'max:500'],
        ]);

        $categories = Category::query()
        ->withCount('products')
        ->when(
            $filters['collection'] ?? null,
            fn($query, $slug) => $query->whereRelation('collection', 'slug', $slug)
        )
        ->orderBy('sort_order')
        ->orderBy('name')
        ->get();

        return CategoryResource::collection($categories);
    }
}
