<?php

use App\Http\Controllers\BookController;
use App\Http\Controllers\UserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::post('register',[UserController::class,'register']);
Route::post('login',[UserController::class,'login']);

Route::get('book',[BookController::class,'getBooksByCategory']); 

Route::middleware('auth:sanctum')->group(function()
{
    Route::post('book',[BookController::class,'store'])->middleware('CheckUser');
    Route::post('logout',[UserController::class,'logout']);
    Route::post('logoutAll',[UserController::class,'logoutAll']);


});
