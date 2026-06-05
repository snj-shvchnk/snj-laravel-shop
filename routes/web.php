<?php

use App\Http\Controllers\CatalogController;
use Illuminate\Support\Facades\Route;

Route::get('/', [CatalogController::class, 'index'])->name('catalog.index');
Route::post('/categories', [CatalogController::class, 'storeCategory'])->name('catalog.categories.store');
Route::put('/categories/{category}', [CatalogController::class, 'updateCategory'])->name('catalog.categories.update');
Route::delete('/categories/{category}', [CatalogController::class, 'destroyCategory'])->name('catalog.categories.destroy');
Route::post('/products', [CatalogController::class, 'storeProduct'])->name('catalog.products.store');
Route::put('/products/{product}', [CatalogController::class, 'updateProduct'])->name('catalog.products.update');
Route::delete('/products/{product}', [CatalogController::class, 'destroyProduct'])->name('catalog.products.destroy');

