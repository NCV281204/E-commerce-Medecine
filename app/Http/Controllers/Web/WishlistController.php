<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\WishlistItem;
use Illuminate\Http\Request;
use Inertia\Inertia;

class WishlistController extends Controller
{
    /**
     * Display the wishlist page
     *
     * @return \Inertia\Response
     */
    public function index()
    {
        // Get wishlist items based on authentication status
        if (auth()->check()) {
            // Authenticated user: get from database
            $wishlistItems = auth()->user()->wishlistItems()
                ->with(['product.primaryImage', 'product.category'])
                ->get();
        } else {
            // Guest user: get from session
            $wishlistItems = $this->getWishlistFromSession();
        }

        return Inertia::render('Web/Wishlist/Index', [
            'wishlistItems' => $wishlistItems,
            'wishlistCount' => $wishlistItems->count()
        ]);
    }

    /**
     * Get wishlist items from session (for guest users)
     *
     * @return \Illuminate\Support\Collection
     */
    private function getWishlistFromSession()
    {
        $wishlistData = session('wishlist', []);
        
        if (empty($wishlistData)) {
            return collect([]);
        }

        $products = Product::whereIn('id', $wishlistData)
            ->with(['primaryImage', 'category'])
            ->get()
            ->keyBy('id');

        return collect($wishlistData)->map(function ($productId) use ($products) {
            $product = $products->get($productId);
            if (!$product) {
                return null;
            }

            return [
                'id' => $productId, // Use product_id as identifier for guest
                'product_id' => $productId,
                'product' => $product,
            ];
        })->filter();
    }

    /**
     * Add a product to the wishlist or restore it if trashed
     *
     * @param  \Illuminate\Http\Request  $request
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'product_id' => ['required', 'exists:products,id'],
            ]);

            $product = Product::findOrFail($validated['product_id']);

            // Check if user is authenticated or guest
            if (auth()->check()) {
                // Authenticated user: save to database
                $existingItem = WishlistItem::withTrashed()
                    ->where('user_id', auth()->id())
                    ->where('product_id', $validated['product_id'])
                    ->first();

                // If the product is already in the wishlist, restore it
                // If the product is not in the wishlist, add it
                if ($existingItem && $existingItem->trashed()) {
                    $existingItem->restore();
                } elseif (!$existingItem) {
                    WishlistItem::create([
                        'user_id'    => auth()->id(),
                        'product_id' => $validated['product_id'],
                    ]);
                }

                $wishlistCount = auth()->user()->wishlistItems()->count();
            } else {
                // Guest user: save to session
                $wishlist = session('wishlist', []);
                
                // Check if product already exists
                if (!in_array($validated['product_id'], $wishlist)) {
                    $wishlist[] = $validated['product_id'];
                    session(['wishlist' => $wishlist]);
                }

                $wishlistCount = count($wishlist);
            }

            return back()->with([
                'success'       => 'Product added to wishlist successfully.',
                'wishlistCount' => $wishlistCount
            ]);
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to add product to wishlist. Please try again.');
        }
    }

    /**
     * Remove a product from the wishlist
     *
     * @param  int  $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy($id)
    {
        try {
            if (auth()->check()) {
                // Authenticated user: delete from database
                $wishlistItem = WishlistItem::where('id', $id)
                    ->where('user_id', auth()->id())
                    ->firstOrFail();

                $wishlistItem->delete();

                $wishlistCount = auth()->user()->wishlistItems()->count();
            } else {
                // Guest user: remove from session
                $wishlist = session('wishlist', []);
                $wishlist = array_filter($wishlist, function ($productId) use ($id) {
                    return $productId != $id;
                });

                session(['wishlist' => array_values($wishlist)]);
                
                $wishlistCount = count($wishlist);
            }

            return redirect()->route('wishlist.index')->with([
                'success'       => 'Product removed from wishlist successfully.',
                'wishlistCount' => $wishlistCount
            ]);
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to remove product from wishlist. Please try again.');
        }
    }

    /**
     * Toggle a product in the wishlist (add if not exists, remove if exists, restore if trashed)
     *
     * @param  \Illuminate\Http\Request  $request
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function toggle(Request $request)
    {
        try {
            $validated = $request->validate([
                'product_id' => ['required', 'exists:products,id'],
            ]);

            $message = '';

            if (auth()->check()) {
                // Authenticated user: check for existing item including trashed ones
                $existingItem = WishlistItem::withTrashed()
                    ->where('user_id', auth()->id())
                    ->where('product_id', $validated['product_id'])
                    ->first();

                if ($existingItem) {
                    if ($existingItem->trashed()) {
                        // If item exists but is trashed, restore it
                        $existingItem->restore();
                        $message = 'Product added back to wishlist successfully.';
                    } else {
                        // If item exists and is not trashed, delete it
                        $existingItem->delete();
                        $message = 'Product removed from wishlist successfully.';
                    }
                } else {
                    // If item doesn't exist at all, create it
                    WishlistItem::create([
                        'user_id'    => auth()->id(),
                        'product_id' => $validated['product_id'],
                    ]);
                    $message = 'Product added to wishlist successfully.';
                }

                $wishlistCount = auth()->user()->wishlistItems()->count();
            } else {
                // Guest user: toggle in session
                $wishlist = session('wishlist', []);
                $productId = $validated['product_id'];

                if (in_array($productId, $wishlist)) {
                    // Remove from wishlist
                    $wishlist = array_filter($wishlist, function ($id) use ($productId) {
                        return $id != $productId;
                    });
                    $message = 'Product removed from wishlist successfully.';
                } else {
                    // Add to wishlist
                    $wishlist[] = $productId;
                    $message = 'Product added to wishlist successfully.';
                }

                session(['wishlist' => array_values($wishlist)]);
                
                $wishlistCount = count($wishlist);
            }

            return back()->with([
                'success'       => $message,
                'wishlistCount' => $wishlistCount
            ]);
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to update wishlist. Please try again.');
        }
    }
}
