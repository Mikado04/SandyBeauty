<?php

namespace App\Http\Controllers;

use App\Http\Resources\ProductCollectionResource;
use App\Models\ProductCollection;

class CollectionController extends Controller
{
    //
    public function index()
    {
        $collections = ProductCollection::query()
        ->withCount('categories')
        ->orderBy('sort_order')
        ->orderBy('name')
        ->get();

        return ProductCollectionResource::collection($collections);
    }
}
