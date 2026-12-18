<?php

use App\Http\Controllers\BookController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WalletController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::post('register', [UserController::class, 'register']);
Route::post('login', [UserController::class, 'login']);
Route::post('dashboardLogin', [UserController::class, 'dashboardLogin']);

Route::middleware('auth:sanctum')->group(function () {

    Route::post('logout', [UserController::class, 'logout']);
    Route::post('logoutAll', [UserController::class, 'logoutAll']);

    // Wallet
    Route::get('wallet', [WalletController::class, 'showWallet']);
    Route::get('wallets', [WalletController::class, 'index'])->middleware('CheckUser');
    Route::post('recharge', [WalletController::class, 'requestRecharge']);
    Route::post('wallet/recharge/{id}/approve', [WalletController::class, 'approveRecharge'])->middleware('CheckUser');
    Route::post('wallet/recharge/{id}/reject', [WalletController::class, 'rejectRecharge'])->middleware('CheckUser');
    Route::get('wallet/all-recharge-requests', [WalletController::class, 'allRechargeRequests'])->middleware('CheckUser');
    Route::get('wallet/recharge-requests', [WalletController::class, 'rechargeRequestForUser']);
    Route::delete('wallet/cancel-recharge-requests/{id}', [WalletController::class, 'cancelRechargeRequest']);


    // Books
    Route::post('book', [BookController::class, 'store'])->middleware('CheckUser');
    Route::put('book/{id}', [BookController::class, 'update'])->middleware('CheckUser');
    Route::delete('book/{id}', [BookController::class, 'destroy'])->middleware('CheckUser');

 Route::post('storeo_order',[OrderController::class,'store']);
 Route::delete('delete_order/{id}',[OrderController::class,'deleteOrder']);


 Route::post('book',[BookController::class,'store'])->middleware('CheckUser');
 Route::put('book/{id}',[BookController::class,'update'])->middleware('CheckUser');
 Route::delete('book/{id}',[BookController::class,'destroy'])->middleware('CheckUser');


    Route::get('categories/{id}/books', [BookController::class, 'getBooksByCategory']);
    Route::get('books/{id}', [BookController::class, 'show']);
    Route::get('books', [BookController::class, 'all']);

    // Categories
    Route::get('categories', [CategoryController::class, 'index']);
    Route::post('categories', [CategoryController::class, 'store'])->middleware('CheckUser');

    // Search
    Route::get('search/books', [BookController::class, 'search']);

});