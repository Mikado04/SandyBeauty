<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class ProductController extends Controller
{
    //
    public function store(ProductRequest $request): JsonResponse
    {
        $product = Product::create($request->validated());

        return ProductResource::make($this->withRelations($product))
            ->response()
            ->setStatusCode(201);
    }

    public function update(ProductRequest $request, Product $product): JsonResponse
    {
        $product->update($request->validated());

        return ProductResource::make($this->withRelations($product))
            ->response()
            ->setStatusCode(200);
    }

    public function destroy(Product $product): Response
    {
        $product->delete();

        return response()->noContent();
    }

    /**
     * Mêmes relations que le GET public, pour que la réponse d'écriture
     * ait exactement la forme que le front attend en lecture.
     */

     /**
     * refresh() est indispensable : les valeurs par défaut définies en base
     * (price_currency, in_stock, sort_order) sont inconnues du modèle juste
     * après create(), et la réponse d'écriture les renverrait à null.
     */

    private function withRelations(Product $product): Product
    {
        return $product
            ->refresh()
            ->load(['category.collection', 'primaryImage'])
            ->loadCount('variants');

    }
}
