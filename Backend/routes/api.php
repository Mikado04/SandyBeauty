<?php

use App\Http\Controllers\CollectionController;
use App\Http\Controllers\CompanyInfoController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\CategoryController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/{product}', [ProductController::class, 'show']);

Route::get('/collections', [CollectionController::class, 'index']);
Route::get('/categories', [CategoryController::class, 'index']);
Route::get('/company-info', [CompanyInfoController::class, 'show']);
