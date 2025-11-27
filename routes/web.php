<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Web\BakongController;
use App\Http\Controllers\Web\CategoryController;
use App\Http\Controllers\Web\DataController;
use App\Http\Controllers\Web\HomeController;
use App\Http\Controllers\Web\ProductController;
use App\Http\Controllers\Web\SearchController;
use App\Http\Controllers\Web\CartController;
use App\Http\Controllers\Web\WishlistController;
use App\Http\Controllers\Web\PageController;
use App\Http\Controllers\Web\CheckoutController;
use App\Http\Controllers\Web\OrderController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/**
 * Public routes
 */
Route::get('/', [HomeController::class, 'index'])->name('index');
Route::get('/home', [HomeController::class, 'index'])->name('index');
Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
Route::get('/categories/{slug}', [CategoryController::class, 'show'])->name('categories.show');
Route::get('/products/{slug}', [ProductController::class, 'show'])->name('products.show');
Route::get('/search', [SearchController::class, 'index'])->name('search');

/**
 * Static pages
 */
Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/contact', [PageController::class, 'contact'])->name('contact');
Route::get('/terms', [PageController::class, 'terms'])->name('terms');


/**
 * Cart routes (accessible to guests and authenticated users)
 */
Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::post('/cart', [CartController::class, 'store'])->name('cart.store');
Route::patch('/cart/{id}', [CartController::class, 'update'])->name('cart.update');
Route::delete('/cart/{id}', [CartController::class, 'destroy'])->name('cart.destroy');

/**
 * Customer routes
 */
Route::middleware(['auth', 'customer'])->group(function () {
    // Order tracking routes
    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{uuid}', [OrderController::class, 'show'])->name('orders.show');
});

/**
 * Checkout routes (accessible to guests and authenticated users)
 */
Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
// Add this line to handle GET requests to /checkout/payment
Route::match(['get', 'post'], '/checkout/payment', [CheckoutController::class, 'payment'])->name('checkout.payment');

/**
 * Checkout routes requiring authentication (only when placing order)
 */
Route::middleware(['auth', 'verified', 'customer'])->group(function () {
    Route::post('/checkout/process', [CheckoutController::class, 'process'])->name('checkout.process');
    Route::get('/checkout/bank-transfer/{order:uuid}', [BakongController::class, 'show'])->name('checkout.bank-transfer');
    Route::get('/checkout/bank-transfer/{order:uuid}/status', [BakongController::class, 'status'])->name('checkout.bank-transfer.status');
    Route::get('/checkout/confirmation/{uuid}', [CheckoutController::class, 'confirmation'])->name('checkout.confirmation');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/user/dashboard', function () {
        $user = auth()->user();
        $adminRoles = [
            \App\Enums\RolesEnum::SUPER_ADMIN->value,
            \App\Enums\RolesEnum::ADMIN->value,
            \App\Enums\RolesEnum::MANAGER->value,
        ];
        
        // Redirect customers to home page - only admins should access dashboard
        if (!$user->hasAnyRole($adminRoles)) {
            return redirect()->route('index')->with('info', 'Customer dashboard is not available. Please use the admin dashboard if you have admin privileges.');
        }

        return redirect()->route('dashboard.index');
    })->name('dashboard');
});

/**
 * Wishlist routes (accessible to guests and authenticated users)
 */
Route::get('/wishlist', [WishlistController::class, 'index'])->name('wishlist.index');
Route::post('/wishlist', [WishlistController::class, 'store'])->name('wishlist.store');
Route::delete('/wishlist/{id}', [WishlistController::class, 'destroy'])->name('wishlist.destroy');
Route::post('/wishlist/toggle', [WishlistController::class, 'toggle'])->name('wishlist.toggle');

/**
 * Authentication routes
 */
Route::middleware('auth')->group(function () {
    // Profile routes
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/avatar', [ProfileController::class, 'updateAvatar'])->name('profile.avatar');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

/**
 * Data routes
 */
Route::group(['prefix' => 'data', 'as' => 'data.'], function () {
    Route::get('categories', [DataController::class, 'categories'])->name('categories');
});

/**
 * Include other routes
 * These routes are loaded in the order they are included.
 */
require __DIR__.'/dashboard.php';
require __DIR__.'/auth.php';
