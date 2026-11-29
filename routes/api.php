<?php

use App\Http\Controllers\BookController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');
Route::post('book',[BookController::class,'store'])->middleware('CheckUser');
Route::get('book',[BookController::class,'getBooksByCategory']); 