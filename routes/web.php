<?php

use App\Http\Controllers\ProductController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/products/create', [ProductController::class, 'create'])->name('products.create');
Route::post('/products/generate', [ProductController::class, 'generate'])->name('products.generate');
Route::post('/products', [ProductController::class, 'store'])->name('products.store');
Route::post('/products/search', [ProductController::class, 'search'])->name('products.search');

