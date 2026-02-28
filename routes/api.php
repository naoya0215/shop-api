<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\ContactController;
use App\Http\Controllers\Api\OrderController;

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::prefix('products')->group(function () {
    Route::get('/', [ProductController::class, 'index']);
    Route::get('/new-arrivals', [ProductController::class, 'newarrivals']);
    Route::get('/{id}', [ProductController::class, 'show']);
});

Route::post('/contacts', [ContactController::class, 'store']);

Route::post('/orders', [OrderController::class, 'store']);