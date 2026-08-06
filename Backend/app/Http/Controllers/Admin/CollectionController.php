<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CollectionRequest;
use App\Http\Resources\ProductCollectionResource;
use App\Models\ProductCollection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

class CollectionController extends Controller
{
    public function store(CollectionRequest $request): JsonResponse
    {
        $collection = ProductCollection::create($request->validated());

        return ProductCollectionResource::make($this->withCounts($collection))
            ->response()
            ->setStatusCode(201);
    }

    public function update(CollectionRequest $request, ProductCollection $collection): JsonResponse
    {
        $collection->update($request->validated());

        return ProductCollectionResource::make($this->withCounts($collection))
            ->response()
            ->setStatusCode(200);
    }

    /**
     * Cascade en chaîne : collection -> catégories -> produits. La garde
     * évite d'effacer tout un pan du catalogue en une requête.
     */
    public function destroy(ProductCollection $collection): Response
    {
        if ($collection->categories()->exists()) {
            throw ValidationException::withMessages([
                'collection' => 'Cette collection contient encore des catégories. Supprimez-les d\'abord.',
            ]);
        }

        $collection->delete();

        return response()->noContent();
    }

    /**
     * loadCount() obligatoire : ProductCollectionResource utilise
     * whenCounted(), la clé categories_count serait absente sinon.
     */
    private function withCounts(ProductCollection $collection): ProductCollection
    {
        return $collection->refresh()->loadCount('categories');
    }
}
