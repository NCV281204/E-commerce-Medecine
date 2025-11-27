<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;
use App\Enums\RolesEnum;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(Request $request): Response|\Illuminate\Http\RedirectResponse
    {
        // If user was trying to access checkout or orders, redirect with login modal trigger
        $intended = $request->session()->get('url.intended');
        if ($intended) {
            if (str_contains($intended, '/checkout')) {
                // Store the intended URL in session so we can redirect after login
                $request->session()->put('checkout.intended', $intended);
                return redirect()->route('cart.index', [
                    'show_login' => '1',
                    'redirect' => $intended
                ])->with('error', 'Please login to continue checkout.');
            } elseif (str_contains($intended, '/orders')) {
                // Store the intended URL in session so we can redirect after login
                $request->session()->put('orders.intended', $intended);
                return redirect()->route('index', [
                    'show_login' => '1',
                    'redirect' => $intended
                ])->with('error', 'Please login to view your orders.');
            }
        }

        return Inertia::render('Auth/Login', [
            'canResetPassword'  => Route::has('password.request'),
            'status'            => session('status'),
        ]);
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        // Store intended URL from request if provided (from modal login)
        if ($request->has('intended_url') && $request->intended_url) {
            $request->session()->put('url.intended', $request->intended_url);
        }

        // Store guest cart and wishlist from session before authentication
        $guestCart = session('cart', []);
        $guestWishlist = session('wishlist', []);

        $request->authenticate();

        $request->session()->regenerate();

        // Merge guest cart with user's cart
        if (!empty($guestCart)) {
            $this->mergeCart($request, $guestCart);
        }

        // Merge guest wishlist with user's wishlist
        if (!empty($guestWishlist)) {
            $this->mergeWishlist($request, $guestWishlist);
        }

        // Clear guest session data after merging
        session()->forget('cart');
        session()->forget('wishlist');

        $user = $request->user();

        $adminRoles = [
            RolesEnum::SUPER_ADMIN->value,
            RolesEnum::ADMIN->value,
            RolesEnum::MANAGER->value,
        ];

        // Redirect non-admin users (customers) to intended URL or home page
        if (! $user->hasAnyRole($adminRoles)) {
            // Check if there's a checkout or orders intended URL stored in session
            $checkoutIntended = $request->session()->pull('checkout.intended');
            $ordersIntended = $request->session()->pull('orders.intended');
            
            if ($checkoutIntended) {
                return redirect()->to($checkoutIntended);
            }
            if ($ordersIntended) {
                return redirect()->to($ordersIntended);
            }
            // Use intended URL from session (set by middleware or from request), fallback to home
            return redirect()->intended(route('index'));
        }

        // For admin users, always redirect to the dashboard (ignore any intended customer URLs)
        return redirect()->route('dashboard.index');
    }

    /**
     * Merge guest cart with authenticated user's cart
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  array  $guestCart
     * @return void
     */
    private function mergeCart(Request $request, array $guestCart): void
    {
        $user = $request->user();

        foreach ($guestCart as $guestItem) {
            $existingCartItem = $user->cartItems()
                ->where('product_id', $guestItem['product_id'])
                ->first();

            if ($existingCartItem) {
                // Product already in cart, update quantity
                $existingCartItem->update([
                    'quantity' => $existingCartItem->quantity + $guestItem['quantity']
                ]);
            } else {
                // Product not in cart, add it
                $user->cartItems()->create([
                    'product_id' => $guestItem['product_id'],
                    'quantity'   => $guestItem['quantity']
                ]);
            }
        }
    }

    /**
     * Merge guest wishlist with authenticated user's wishlist
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  array  $guestWishlist
     * @return void
     */
    private function mergeWishlist(Request $request, array $guestWishlist): void
    {
        $user = $request->user();

        foreach ($guestWishlist as $productId) {
            $existingWishlistItem = $user->wishlistItems()
                ->where('product_id', $productId)
                ->withTrashed()
                ->first();

            if ($existingWishlistItem && $existingWishlistItem->trashed()) {
                // If item was previously removed, restore it
                $existingWishlistItem->restore();
            } elseif (!$existingWishlistItem) {
                // Product not in wishlist, add it
                $user->wishlistItems()->create([
                    'product_id' => $productId
                ]);
            }
        }
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
