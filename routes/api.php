<?php

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Public\CategoryController as PublicCategoryController;
use App\Http\Controllers\Public\CheckoutController;
use App\Http\Controllers\Public\ProductController as PublicProductController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:60,1')->group(function (): void {
    Route::get('/categories', [PublicCategoryController::class, 'index']);
    Route::get('/products', [PublicProductController::class, 'index'])->name('public.products.index');
    Route::get('/products/{slug}', [PublicProductController::class, 'show'])->name('public.products.show');
});

Route::post('/checkout', [CheckoutController::class, 'store'])->middleware('throttle:10,1');

Route::middleware('throttle:120,1')->group(function (): void {
    Route::prefix('/admin/products')->controller(ProductController::class)->name('admin.products.')->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::get('/{product}', 'show')->name('show');
        Route::put('/{product}', 'update')->name('update');
        Route::patch('/{product}', 'update')->name('update.patch');
        Route::delete('/{product}', 'destroy')->name('destroy');
    });

    Route::prefix('/admin/categories')->controller(CategoryController::class)->group(function (): void {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::get('/{category}', 'show');
        Route::patch('/{category}', 'update');
        Route::delete('/{category}', 'destroy');
    });

    Route::prefix('/admin/orders')->controller(OrderController::class)->group(function (): void {
        Route::get('/', 'index');
        Route::get('/{order}', 'show');
    });
});
