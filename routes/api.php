<?php

use App\Http\Controllers\BookController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WalletController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

//  Authentication (public) 
Route::controller(UserController::class)->group(function () {
    Route::post('register', 'register');
    Route::post('login', 'login');
    Route::post('dashboardLogin', 'dashboardLogin');
});

Route::middleware('auth:sanctum')->group(function () {

    Route::get('user', fn (Request $request) => $request->user());

    Route::controller(UserController::class)->group(function () {
        Route::post('logout', 'logout');
        Route::post('logoutAll', 'logoutAll');
    });

    //  Profile 
    Route::prefix('profile')->controller(ProfileController::class)->group(function () {
        Route::get('/', 'show');
        Route::put('/', 'update');
        Route::put('password', 'changePassword');
    });

    // Books & Categories 
    Route::controller(BookController::class)->group(function () {
        Route::get('books', 'all');
        Route::get('books/{id}', 'show');
        Route::get('search/books', 'search');
        Route::get('categories/{id}/books', 'getBooksByCategory');
    });

    Route::get('categories', [CategoryController::class, 'index']);

    // My Wallet 
    Route::get('wallet', [WalletController::class, 'showWallet']);

    //  Notifications 
    Route::prefix('notifications')->group(function () {
        Route::get('/', function (Request $request) {
            return response()->json(
                $request->user()->notifications()->latest()->get()
            );
        });

        Route::post('{id}/read', function (Request $request, $id) {
            $request->user()->notifications()->findOrFail($id)->markAsRead();

            return response()->json(['message' => 'Notification marked as read']);
        });
    });

    // Borrower only 
    Route::middleware('CheckBorrower')->group(function () {

        Route::controller(OrderController::class)->group(function () {
            Route::post('storeo_order', 'store');
            Route::delete('delete_order/{id}', 'deleteOrder');
            Route::get('my-orders', 'getOrdersUser');
            Route::get('archive', 'archive');
            Route::post('orders/{id}/confirm-receipt', 'confirmReceipt');
        });

        Route::post('recharge', [WalletController::class, 'requestRecharge']);

        Route::prefix('wallet')->controller(WalletController::class)->group(function () {
            Route::get('recharge-requests', 'rechargeRequestForUser');
            Route::delete('cancel-recharge-requests/{id}', 'cancelRechargeRequest');
        });

        Route::prefix('favorites')->controller(FavoriteController::class)->group(function () {
            Route::get('/', 'index');
            Route::post('{book}', 'store');
            Route::delete('{book}', 'destroy');
        });
    });

    // Library owner only 
    Route::middleware('CheckUser')->group(function () {

        Route::prefix('book')->controller(BookController::class)->group(function () {
            Route::post('/', 'store');
            Route::put('{id}', 'update');
            Route::delete('{id}', 'destroy');
        });

    

        Route::prefix('orders')->controller(OrderController::class)->group(function () {
            Route::get('/', 'getOrders');
            Route::put('{id}/status', 'updateStatus');
        });

        Route::get('wallets', [WalletController::class, 'index']);
        Route::prefix('wallet')->controller(WalletController::class)->group(function () {
            Route::get('all-recharge-requests', 'allRechargeRequests');
            Route::post('recharge/{id}/approve', 'approveRecharge');
            Route::post('recharge/{id}/reject', 'rejectRecharge');
        });

        Route::prefix('reports')->controller(ReportController::class)->group(function () {
            Route::get('borrowed-books', 'borrowedBooks');
            Route::get('orders', 'orders');
        });
    });
});