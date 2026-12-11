<?php

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\AuthController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');

Route::middleware('auth:sanctum')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::middleware('admin')->prefix('/admin/products')->controller(ProductController::class)->name('admin.products.')->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::get('/{product}', 'show')->name('show');
        Route::put('/{product}', 'update')->name('update');
        Route::patch('/{product}', 'update')->name('update.patch');
        Route::delete('/{product}', 'destroy')->name('destroy');
    });

    Route::middleware('admin')->prefix('/admin/categories')->controller(CategoryController::class)->group(function (): void {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::get('/{category}', 'show');
        Route::patch('/{category}', 'update');
        Route::delete('/{category}', 'destroy');
    });

    Route::middleware('admin')->prefix('/admin/orders')->controller(OrderController::class)->group(function (): void {
        Route::get('/', 'index');
        Route::get('/{order}', 'show');
    });
});

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');
