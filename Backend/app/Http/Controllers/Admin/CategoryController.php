<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

class CategoryController extends Controller
{
    public function store(CategoryRequest $request): JsonResponse
    {
        $category = Category::create($request->validated());

        return CategoryResource::make($this->withCounts($category))
            ->response()
            ->setStatusCode(201);
    }

    public function update(CategoryRequest $request, Category $category): JsonResponse
    {
        $category->update($request->validated());

        return CategoryResource::make($this->withCounts($category))
            ->response()
            ->setStatusCode(200);
    }

    /**
     * products.category_id est en cascadeOnDelete : sans cette garde,
     * supprimer une catégorie effacerait silencieusement ses produits.
     */
    public function destroy(Category $category): Response
    {
        if ($category->products()->exists()) {
            throw ValidationException::withMessages([
                'category' => 'Cette catégorie contient encore des produits. Déplacez-les ou supprimez-les d\'abord.',
            ]);
        }

        $category->delete();

        return response()->noContent();
    }

    /**
     * refresh() pour les valeurs par défaut de la base, loadCount() parce que
     * CategoryResource lit products_count sans passer par whenCounted().
     */
    private function withCounts(Category $category): Category
    {
        return $category->refresh()->loadCount('products');
    }
}
