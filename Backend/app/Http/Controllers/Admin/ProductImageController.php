<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductImageRequest;
use App\Http\Resources\ProductImageResource;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class ProductImageController extends Controller
{
    public function store(ProductImageRequest $request, Product $product): JsonResponse
    {
        $chemin = $request->file('image')->store('produits', 'public');

        $image = $product->images()->create(array_merge(
            $request->safe()->except('image'),
            ['path' => $chemin]
        ));

        $image->refresh();

        // Première image d'un produit : elle devient la principale d'office.
        // Sans ça, is_primary serait false partout alors que le site public
        // affiche bien un visuel — la relation primaryImage() se rabat sur le
        // premier par sort_order. Le front d'administration afficherait donc
        // « aucun visuel principal » pour un produit qui en a un.
        if ($product->images()->count() === 1) {
            $image->update(['is_primary' => true]);
        }

        if ($image->is_primary) {
            $this->retirerLesAutresPrincipales($image);
        }

        return ProductImageResource::make($image->refresh())
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Modification des métadonnées seulement — le fichier ne se remplace pas
     * (voir ProductImageRequest).
     */
    public function update(ProductImageRequest $request, ProductImage $image): JsonResponse
    {
        $image->update($request->validated());

        if ($image->is_primary) {
            $this->retirerLesAutresPrincipales($image);
        }

        return ProductImageResource::make($image->refresh())
            ->response()
            ->setStatusCode(200);
    }

    public function destroy(ProductImage $image): Response
    {
        $etaitPrincipale = $image->is_primary;
        $produitId       = $image->product_id;

        // Le fichier est retiré par le hook `deleting` du modèle, pour que tout
        // chemin de suppression nettoie le disque de la même façon.
        $image->delete();

        // Supprimer la principale laisserait le produit sans visuel désigné.
        if ($etaitPrincipale) {
            ProductImage::where('product_id', $produitId)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->first()
                ?->update(['is_primary' => true]);
        }

        return response()->noContent();
    }

    /**
     * Un seul visuel principal par produit.
     *
     * La relation primaryImage() trie par is_primary puis sort_order et prend le
     * premier : avec deux images marquées principales, celle qui gagne dépend du
     * sort_order, donc d'un détail que l'admin ne contrôle pas explicitement.
     */
    private function retirerLesAutresPrincipales(ProductImage $image): void
    {
        ProductImage::where('product_id', $image->product_id)
            ->whereKeyNot($image->getKey())
            ->where('is_primary', true)
            ->update(['is_primary' => false]);
    }
}
