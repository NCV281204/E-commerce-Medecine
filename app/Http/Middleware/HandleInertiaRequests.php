<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        // Determine cart and wishlist counts based on authentication status
        if ($request->user()) {
            // Filter out cart items with missing products
            $cartItems = $request->user()->cartItems()
                ->with('product')
                ->get()
                ->filter(function ($item) {
                    return $item->product !== null;
                });
            $cartCount = $cartItems->sum('quantity');
            $wishlistCount = $request->user()->wishlistItems()->count();
            $wishlistItems = $request->user()->wishlistItems()->get(['id', 'product_id'])->toArray();
        } else {
            // Guest user: get from session and validate products exist
            $cartSession = session('cart', []);
            if (!empty($cartSession)) {
                $productIds = array_column($cartSession, 'product_id');
                $existingProductIds = \App\Models\Product::whereIn('id', $productIds)
                    ->pluck('id')
                    ->toArray();
                
                // Filter cart session to only include existing products
                $cartSession = array_filter($cartSession, function ($item) use ($existingProductIds) {
                    return in_array($item['product_id'], $existingProductIds);
                });
                
                // Update session with filtered cart
                if (count($cartSession) !== count(session('cart', []))) {
                    session(['cart' => array_values($cartSession)]);
                }
            }
            $cartCount = collect($cartSession)->sum('quantity');
            $wishlistSession = session('wishlist', []);
            $wishlistCount = count($wishlistSession);
            $wishlistItems = collect($wishlistSession)->map(function ($productId) {
                return ['id' => $productId, 'product_id' => $productId];
            })->toArray();
        }

        $user = $request->user();

        return array_merge(parent::share($request), [
            'auth' => [
                'user' => $user ? [
                    'id'          => $user->id,
                    'name'        => $user->name,
                    'email'       => $user->email,
                    'avatar'      => $user->avatar ? Storage::url($user->avatar) : null,
                    'roles'       => $user->roles()->get(['name'])->toArray(),
                    // Expose all permission names so the frontend can control visibility
                    'permissions' => $user->getAllPermissions()->pluck('name')->toArray(),
                ] : null,
                'wishlistItems' => $wishlistItems,
            ],
            'cartCount'     => $cartCount,
            'wishlistCount' => $wishlistCount,
            'ordersCount'   => $request->user() ?
                $request->user()->orders()
                    ->where('status', '!=', \App\Enums\OrderStatus::COMPLETED->value)
                    ->count() : 0,
            'flash' => [
                'success'   => session('success'),
                'error'     => session('error'),
            ],
            // Only share UNREAD notifications for admin-type users
            'notifications' => $user && $user->hasAnyRole([
                \App\Enums\RolesEnum::SUPER_ADMIN->value,
                \App\Enums\RolesEnum::ADMIN->value,
                \App\Enums\RolesEnum::MANAGER->value
            ]) ?
                $user->unreadNotifications()->latest()->take(5)->get() : [],
            'unreadNotificationsCount' => $user && $user->hasAnyRole([
                \App\Enums\RolesEnum::SUPER_ADMIN->value,
                \App\Enums\RolesEnum::ADMIN->value,
                \App\Enums\RolesEnum::MANAGER->value
            ]) ?
                $user->unreadNotifications()->count() : 0,
        ]);
    }
}
