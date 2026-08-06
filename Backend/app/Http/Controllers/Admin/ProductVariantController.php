<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductVariantRequest;
use App\Http\Resources\ProductVariantResource;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class ProductVariantController extends Controller
{
    /**
     * Créée sous son produit parent : une variante n'existe pas seule.
     */
    public function store(ProductVariantRequest $request, Product $product): JsonResponse
    {
        $variante = $product->variants()->create($request->validated());

        return ProductVariantResource::make($this->prepare($variante))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Modifiée par son seul identifiant : répéter le produit parent dans l'URL
     * n'apporterait rien et ouvrirait la question des couples incohérents.
     */
    public function update(ProductVariantRequest $request, ProductVariant $variant): JsonResponse
    {
        $variant->update($request->validated());

        return ProductVariantResource::make($this->prepare($variant))
            ->response()
            ->setStatusCode(200);
    }

    public function destroy(ProductVariant $variant): Response
    {
        $variant->delete();

        return response()->noContent();
    }

    /**
     * refresh() pour les valeurs par défaut de la base (in_stock, sort_order).
     * load('product') parce que ProductVariantResource lit
     * $this->product->price_currency : la devise d'une variante est héritée du
     * produit. Sans ce load, la ressource déclencherait une requête de plus.
     */
    private function prepare(ProductVariant $variante): ProductVariant
    {
        return $variante->refresh()->load('product');
    }
}
