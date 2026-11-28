<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

// The public website will be the React app. This Laravel app is the admin dashboard.
Route::redirect('/', '/dashboard');

// Every dashboard page: logged in + email verified + admin role.
// The pages are only "shells": their data comes from /api/admin/* with Axios.
Route::middleware(['auth', 'verified', 'admin'])->group(function () {

    Route::view('/dashboard', 'admin.overview')->name('dashboard');

    Route::prefix('dashboard')->name('admin.')->group(function () {
        Route::view('stores', 'admin.stores')->name('stores');
        Route::view('products', 'admin.products')->name('products');
        Route::view('orders', 'admin.orders')->name('orders');
        Route::view('users', 'admin.users')->name('users');

        // Categories and occasions share one view (same fields)
        Route::view('categories', 'admin.taxonomy', [
            'title' => 'Categories',
            'subtitle' => 'Product categories shown on the website',
            'singular' => 'category',
            'endpoint' => '/categories',
        ])->name('categories');

        Route::view('occasions', 'admin.taxonomy', [
            'title' => 'Occasions',
            'subtitle' => 'Occasions used for "Shop by occasion" and wishlists',
            'singular' => 'occasion',
            'endpoint' => '/occasions',
        ])->name('occasions');
    });

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
