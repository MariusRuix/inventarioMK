<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\SalesController;
use App\Http\Controllers\Api\ProductManagementController;

Route::post('/sales', [SalesController::class, 'store']);
Route::post('/products', [ProductManagementController::class, 'store']);
Route::post('/products/add-batch', [ProductManagementController::class, 'addBatch']);

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');
