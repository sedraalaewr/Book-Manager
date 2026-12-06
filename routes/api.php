<?php

use App\Http\Controllers\BookController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\UserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');
Route::post('register',[UserController::class,'register']);
Route::post('login',[UserController::class,'login']);

Route::middleware('auth:sanctum')->group(function () {
 Route::post('logout',[UserController::class,'logout']);
 Route::post('logoutAll',[UserController::class,'logoutAll']);


Route::post('book',[BookController::class,'store'])->middleware('CheckUser');
Route::get('categories/{id}books',[BookController::class,'getBooksByCategory']);
Route::get('books/{id}', [BookController::class, 'show']);
 
Route::get('categories', [CategoryController::class, 'index']);
Route::post('categories', [CategoryController::class, 'store'])->middleware('CheckUser'); 
});
