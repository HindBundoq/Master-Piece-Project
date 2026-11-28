<?php

use App\Http\Controllers\Api\Admin\CategoryController;
use App\Http\Controllers\Api\Admin\DashboardController;
use App\Http\Controllers\Api\Admin\OccasionController;
use App\Http\Controllers\Api\Admin\OrderController;
use App\Http\Controllers\Api\Admin\ProductController;
use App\Http\Controllers\Api\Admin\StoreController;
use App\Http\Controllers\Api\Admin\StoreStatusController;
use App\Http\Controllers\Api\Admin\UserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Admin API  (all URLs start with /api/admin)
|--------------------------------------------------------------------------
| auth:sanctum -> the user must be logged in (session cookie from the dashboard)
| admin        -> the user must have role = admin
*/
Route::middleware(['auth:sanctum', 'admin'])->prefix('admin')->name('api.admin.')->group(function () {

    // The logged-in admin
    Route::get('/me', function (Request $request) {
        return response()->json([
            'id' => $request->user()->id,
            'name' => $request->user()->name,
            'email' => $request->user()->email,
            'role' => $request->user()->role,
        ]);
    })->name('me');

    // Overview page: numbers + recent activity
    Route::get('/stats', DashboardController::class)->name('stats');

    // CRUD (apiResource = index, store, show, update, destroy)
    Route::apiResource('categories', CategoryController::class);
    Route::apiResource('occasions', OccasionController::class);
    Route::apiResource('stores', StoreController::class);
    Route::apiResource('products', ProductController::class);

    // Store status workflow
    Route::controller(StoreStatusController::class)->prefix('stores/{store}')->name('stores.')->group(function () {
        Route::post('approve', 'approve')->name('approve');
        Route::post('reject', 'reject')->name('reject');
        Route::post('pause', 'pause')->name('pause');
        Route::post('activate', 'activate')->name('activate');
    });

    // Orders: created by the checkout, monitored by the admin
    Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::patch('orders/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.status');

    // Members (read-only)
    Route::get('users', [UserController::class, 'index'])->name('users.index');
    Route::get('users/{user}', [UserController::class, 'show'])->name('users.show');
});
