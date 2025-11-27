<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\CartItem;
use App\Models\Product;
use Illuminate\Http\Request;
use Inertia\Inertia;

class CartController extends Controller
{
    /**
     * Display the cart page
     *
     * @return \Inertia\Response
     */
    public function index()
    {
        // Get cart items based on authentication status
        if (auth()->check()) {
            // Authenticated user: get from database
            $cartItems = auth()->user()->cartItems()
                ->with(['product.primaryImage', 'product.category'])
                ->get();
            
            // Clean up orphaned cart items (items with deleted products)
            $orphanedItems = $cartItems->filter(function ($item) {
                return $item->product === null;
            });
            
            if ($orphanedItems->isNotEmpty()) {
                CartItem::whereIn('id', $orphanedItems->pluck('id'))->delete();
            }
            
            // Filter out items with missing products
            $cartItems = $cartItems->filter(function ($item) {
                return $item->product !== null;
            })->values();
        } else {
            // Guest user: get from session
            $cartItems = $this->getCartFromSession();
        }

        return Inertia::render('Web/Cart/Index', [
            'cartItems' => $cartItems,
            'cartCount' => $cartItems->sum('quantity')
        ]);
    }

    /**
     * Get cart items from session (for guest users)
     *
     * @return \Illuminate\Support\Collection
     */
    private function getCartFromSession()
    {
        $cartData = session('cart', []);
        $productIds = array_column($cartData, 'product_id');

        if (empty($productIds)) {
            return collect([]);
        }

        $products = Product::whereIn('id', $productIds)
            ->with(['primaryImage', 'category'])
            ->get()
            ->keyBy('id');

        return collect($cartData)->map(function ($item) use ($products) {
            $product = $products->get($item['product_id']);
            if (!$product) {
                return null;
            }

            return [
                'id' => $item['product_id'], // Use product_id as identifier for guest
                'product_id' => $item['product_id'],
                'quantity' => $item['quantity'],
                'product' => $product,
            ];
        })->filter();
    }

    /**
     * Add a product to the cart
     *
     * @param  \Illuminate\Http\Request  $request
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'product_id'    => ['required', 'exists:products,id'],
                'quantity'      => ['required', 'integer', 'min:1']
            ]);

            $product = Product::findOrFail($validated['product_id']);

            if ($product->stock < $validated['quantity']) {
                return back()->with('error', 'Not enough stock available.');
            }

            // Check if user is authenticated or guest
            if (auth()->check()) {
                // Authenticated user: save to database
                $existingItem = CartItem::where('user_id', auth()->id())
                    ->where('product_id', $validated['product_id'])
                    ->first();

                if ($existingItem) {
                    $newQuantity = $existingItem->quantity + $validated['quantity'];
                    if ($product->stock < $newQuantity) {
                        return back()->with('error', 'Cannot add more of this item (stock limit reached).');
                    }
                    $existingItem->update(['quantity' => $newQuantity]);
                } else {
                    CartItem::create([
                        'user_id'       => auth()->id(),
                        'product_id'    => $validated['product_id'],
                        'quantity'      => $validated['quantity']
                    ]);
                }

                $cartCount = auth()->user()->cartItems()->sum('quantity');
            } else {
                // Guest user: save to session
                $cart = session('cart', []);
                
                // Check if product already exists in session cart
                $existingIndex = array_search($validated['product_id'], array_column($cart, 'product_id'));
                
                if ($existingIndex !== false) {
                    $newQuantity = $cart[$existingIndex]['quantity'] + $validated['quantity'];
                    if ($product->stock < $newQuantity) {
                        return back()->with('error', 'Cannot add more of this item (stock limit reached).');
                    }
                    $cart[$existingIndex]['quantity'] = $newQuantity;
                } else {
                    $cart[] = [
                        'product_id' => $validated['product_id'],
                        'quantity'   => $validated['quantity']
                    ];
                }

                session(['cart' => $cart]);
                
                $cartCount = collect($cart)->sum('quantity');
            }

            return back()->with([
                'success'   => 'Product added to cart successfully.',
                'cartCount' => $cartCount
            ]);
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to add product to cart. Please try again.');
        }
    }

    /**
     * Remove the specified cart item.
     *
     * @param  int  $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy($id)
    {
        try {
            if (auth()->check()) {
                // Authenticated user: delete from database
                $cartItem = CartItem::where('id', $id)
                    ->where('user_id', auth()->id())
                    ->firstOrFail();

                $cartItem->delete();

                $cartCount = auth()->user()->cartItems()->sum('quantity');
            } else {
                // Guest user: remove from session
                $cart = session('cart', []);
                
                // Find and remove the item
                $cart = array_filter($cart, function ($item) use ($id) {
                    return $item['product_id'] != $id;
                });

                session(['cart' => array_values($cart)]);
                
                $cartCount = collect($cart)->sum('quantity');
            }

            return redirect()->route('cart.index')->with([
                'success' => 'Item removed from cart successfully.',
                'cartCount' => $cartCount
            ]);
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to remove item from cart. Please try again.');
        }
    }

    /**
     * Update the quantity of a cart item
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'action'   => ['nullable', 'in:increment,decrement'],
            'quantity' => ['nullable', 'integer', 'min:1']
        ]);

        try {
            if (auth()->check()) {
                $cartItem = CartItem::where('id', $id)
                    ->where('user_id', auth()->id())
                    ->with('product')
                    ->firstOrFail();

                $product = $cartItem->product;

                $newQuantity = $cartItem->quantity;
                if (!empty($validated['action'])) {
                    $newQuantity += $validated['action'] === 'increment' ? 1 : -1;
                } elseif (!empty($validated['quantity'])) {
                    $newQuantity = $validated['quantity'];
                }

                if ($newQuantity < 1) {
                    $newQuantity = 1;
                }

                if ($product && $product->stock < $newQuantity) {
                    return back()->with('error', 'Cannot add more of this item (stock limit reached).');
                }

                $cartItem->update(['quantity' => $newQuantity]);

                $cartCount = auth()->user()->cartItems()->sum('quantity');
            } else {
                // Guest session cart
                $cart = session('cart', []);
                $index = array_search((int) $id, array_column($cart, 'product_id'));

                if ($index === false) {
                    return back();
                }

                $product = Product::find($cart[$index]['product_id']);

                $newQuantity = $cart[$index]['quantity'];
                if (!empty($validated['action'])) {
                    $newQuantity += $validated['action'] === 'increment' ? 1 : -1;
                } elseif (!empty($validated['quantity'])) {
                    $newQuantity = (int) $validated['quantity'];
                }

                if ($newQuantity < 1) {
                    $newQuantity = 1;
                }

                if ($product && $product->stock < $newQuantity) {
                    return back()->with('error', 'Cannot add more of this item (stock limit reached).');
                }

                $cart[$index]['quantity'] = $newQuantity;
                session(['cart' => $cart]);

                $cartCount = collect($cart)->sum('quantity');
            }

            return back()->with([
                'success' => 'Cart updated successfully.',
                'cartCount' => $cartCount
            ]);
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to update cart. Please try again.');
        }
    }

}
