<?php

use App\Http\Controllers\Api\Auth\AdminController;
use App\Http\Controllers\Api\Auth\CustomerController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\ProductController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/products', function (Request $request) {
    return response()->json(['mg' => 'list of products']);
})->middleware('auth:sanctum','permission:view products');

Route::prefix('admin')->group(function(){
    Route::post('/register', [AdminController::class, 'register']);
    Route::post('/login', [AdminController::class, 'login']);
    Route::middleware(['auth:sanctum','isAdmin'])->post('/logout', [AdminController::class, 'logout']);
});

Route::prefix('customer')->group(function(){
    Route::post('/register', [CustomerController::class, 'register']);
    Route::post('/login', [CustomerController::class, 'login']);
    Route::middleware(['auth:sanctum','isCustomer'])->post('/logout', [CustomerController::class, 'logout']);
});

// Products
Route::apiResource('products', ProductController::class)->only(['index', 'show']);
Route::middleware(['auth:sanctum','permission:create products'])->group(function(){
    Route::apiResource('products', ProductController::class)->except(['index', 'show']);
});

// Categories
Route::apiResource('categories', CategoryController::class)->only(['index', 'show']);
Route::middleware(['auth:sanctum','permission:create categories'])->group(function(){
    Route::apiResource('categories', CategoryController::class)->except(['index', 'show']);
});
Route::get('categories/{category}/products', [CategoryController::class, 'products'])
    ->name('categories.products');
