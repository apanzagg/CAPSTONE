<?php

use App\Http\Controllers\BananaController;
use Illuminate\Support\Facades\Route;

Route::get('/', [BananaController::class, 'index'])->name('home');
Route::get('/classify', [BananaController::class, 'index'])->name('classify.index');
Route::post('/classify', [BananaController::class, 'classify'])->name('classify');
Route::get('/history', [BananaController::class, 'history'])->name('history');
Route::get('/history/{classification}', [BananaController::class, 'show'])->name('classification.show');
