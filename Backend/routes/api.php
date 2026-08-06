<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CollectionController;
use App\Http\Controllers\CompanyInfoController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\CollectionController as AdminCollectionController;
use App\Http\Controllers\Admin\CompanyInfoController as AdminCompanyInfoController;
use App\Http\Controllers\Admin\ProductImageController as AdminImageController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\ProductVariantController as AdminVariantController;
use App\Http\Controllers\OrderController;
use Illuminate\Support\Facades\Route;

// Lecture publique du catalogue. `{product}` accepte l'id ou le slug
// (voir Product::resolveRouteBinding).
Route::middleware('throttle:catalogue')->group(function () {
    Route::get('/products', [ProductController::class, 'index']);
    Route::get('/products/{product}', [ProductController::class, 'show']);

    Route::get('/collections', [CollectionController::class, 'index']);
    Route::get('/categories', [CategoryController::class, 'index']);
    Route::get('/company-info', [CompanyInfoController::class, 'show']);
});

Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:6,1');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
    });
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:3,1');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:6,1');

});

// Commandes du client : ecritures authentifiees mais non administratives.
// Le panier lui-meme vit cote front ; seul le passage de commande est serveur.
Route::middleware(['auth:sanctum', 'throttle:client'])->group(function () {
    Route::get('/orders', [OrderController::class, 'index']);
    Route::post('/orders', [OrderController::class, 'store']);
    Route::get('/orders/{order}', [OrderController::class, 'show']);
});

Route::prefix('admin')
    ->middleware(['auth:sanctum', 'admin', 'throttle:admin'])
    ->group(function () {
        Route::get('/orders', [AdminOrderController::class, 'index']);
        Route::get('/orders/{order}', [AdminOrderController::class, 'show']);
        // Seul le statut evolue : une commande acceptee ne se reecrit pas.
        Route::put('/orders/{order}', [AdminOrderController::class, 'update']);

        Route::post('/products', [AdminProductController::class, 'store']);
        Route::put('/products/{product}', [AdminProductController::class, 'update']);
        Route::delete('/products/{product}', [AdminProductController::class, 'destroy']);

        Route::post('/categories', [AdminCategoryController::class, 'store']);
        Route::put('/categories/{category}', [AdminCategoryController::class, 'update']);
        Route::delete('/categories/{category}', [AdminCategoryController::class, 'destroy']);

        Route::post('/collections', [AdminCollectionController::class, 'store']);
        Route::put('/collections/{collection}', [AdminCollectionController::class, 'update']);
        Route::delete('/collections/{collection}', [AdminCollectionController::class, 'destroy']);

        // Imbrication superficielle : la creation exige le produit parent,
        // la modification et la suppression se suffisent de l'id de la variante.
        Route::post('/products/{product}/variants', [AdminVariantController::class, 'store']);
        Route::put('/variants/{variant}', [AdminVariantController::class, 'update']);
        Route::delete('/variants/{variant}', [AdminVariantController::class, 'destroy']);

        // Envoi de fichier en multipart. Le PUT ne touche qu'aux metadonnees.
        Route::post('/products/{product}/images', [AdminImageController::class, 'store']);
        Route::put('/images/{image}', [AdminImageController::class, 'update']);
        Route::delete('/images/{image}', [AdminImageController::class, 'destroy']);

        // Singleton : pas de creation ni de suppression.
        Route::put('/company-info', [AdminCompanyInfoController::class, 'update']);
    });

