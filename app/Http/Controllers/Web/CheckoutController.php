<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\CartItem;
use App\Services\Bakong\BakongService;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class CheckoutController extends Controller
{
    public function __construct(private readonly BakongService $bakongService)
    {
    }

    /**
     * Show checkout page (shipping information)
     *
     * @return \Inertia\Response |\Illuminate\Http\RedirectResponse
     */
    public function index()
    {
        // Get cart items based on authentication status
        if (Auth::check()) {
            // Authenticated user: get from database
            $user = Auth::user();
            $cartItems = $user->cartItems()
                ->with(['product.primaryImage', 'product.category'])
                ->get()
                ->map(function ($item) {
                    return [
                        'id' => $item->id,
                        'product_id' => $item->product_id,
                        'quantity' => $item->quantity,
                        'product' => $item->product,
                    ];
                });
        } else {
            // Guest user: get from session
            $cartItems = $this->getCartFromSession();
        }

        // Check if cart has items
        if ($cartItems->isEmpty()) {
            return redirect()->route('cart.index')
                ->with('error', 'Your cart is empty. Please add products before checkout.');
        }

        // Calculate cart total
        $cartTotal = $cartItems->sum(function ($item) {
            $quantity = is_array($item) ? $item['quantity'] : $item->quantity;
            $product = is_array($item) ? $item['product'] : $item->product;
            $price = $product['sale_price'] ?? $product['price'] ?? ($product->sale_price ?? $product->price);
            return $quantity * $price;
        });

        return Inertia::render('Web/Checkout/Index', [
            'cartItems' => $cartItems,
            'cartTotal' => $cartTotal,
            'user'      => Auth::user()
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

        $products = \App\Models\Product::whereIn('id', $productIds)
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
     * Show payment page
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Inertia\Response|\Illuminate\Http\RedirectResponse
     */
    public function payment(Request $request)
    {
        if ($request->isMethod('post')) {
            // Validate billing information
            $validated = $request->validate([
                'billing_first_name'      => ['required', 'string', 'max:255'],
                'billing_last_name'       => ['required', 'string', 'max:255'],
                'billing_country'         => ['required', 'string', 'max:100'],
                'billing_street_address'  => ['required', 'string', 'max:500'],
                'billing_state_province'  => ['required', 'string', 'max:255'],
                'billing_phone'           => ['required', 'string', 'max:20'],
                'billing_email'           => ['required', 'email', 'max:255'],
            ]);

            // Build billing address string
            // Ensure country is "Cambodia" (normalize from any input)
            $country = $validated['billing_country'] === 'KH' ? 'Cambodia' : $validated['billing_country'];
            $billingAddress = sprintf(
                "%s, %s, %s, %s",
                $validated['billing_street_address'],
                $validated['billing_state_province'],
                $country,
                $validated['billing_phone']
            );

            // Store billing details in session
            session([
                'checkout.billing_details' => [
                    'first_name' => $validated['billing_first_name'],
                    'last_name' => $validated['billing_last_name'],
                    'country' => $validated['billing_country'],
                    'street_address' => $validated['billing_street_address'],
                    'state_province' => $validated['billing_state_province'],
                    'phone' => $validated['billing_phone'],
                    'email' => $validated['billing_email'],
                ],
                'checkout.shipping_address' => $billingAddress,
                'checkout.phone' => $validated['billing_phone'],
            ]);
        } elseif (! session()->has('checkout.shipping_address')) {
            return redirect()->route('checkout.index')
                ->with('error', 'Please fill in your shipping information first.');
        }

        // Get cart items based on authentication status
        if (Auth::check()) {
            // Authenticated user: get from database
            $user = Auth::user();
            $cartItems = $user->cartItems()
                ->with(['product.primaryImage'])
                ->get()
                ->map(function ($item) {
                    return [
                        'id' => $item->id,
                        'product_id' => $item->product_id,
                        'quantity' => $item->quantity,
                        'product' => $item->product,
                    ];
                });
        } else {
            // Guest user: get from session
            $cartItems = $this->getCartFromSession();
        }

        // Check if cart has items
        if ($cartItems->isEmpty()) {
            return redirect()->route('cart.index')
                ->with('error', 'Your cart is empty. Please add products before checkout.');
        }

        // Calculate cart total
        $cartTotal = $cartItems->sum(function ($item) {
            $quantity = is_array($item) ? $item['quantity'] : $item->quantity;
            $product = is_array($item) ? $item['product'] : $item->product;
            $price = $product['sale_price'] ?? $product['price'] ?? ($product->sale_price ?? $product->price);
            return $quantity * $price;
        });

        return Inertia::render('Web/Checkout/Payment', [
            'cartItems'             => $cartItems,
            'cartTotal'             => $cartTotal,
            'shipping_address'      => session('checkout.shipping_address'),
            'errors'                => session()->get('errors') ? session()->get('errors')->getBag('default')->messages() : (object)[],
        ]);
    }

    /**
     * Process the order
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function process(Request $request)
    {
        // Validate payment information
        $validated = $request->validate([
            'payment_method' => ['required', 'string', 'in:cash,bank_transfer'],
        ]);

        // Get shipping details and phone from session
        $shippingAddress    = session('checkout.shipping_address');
        $phone              = session('checkout.phone');

        if (!$shippingAddress) {
            return redirect()->route('checkout.index')
                ->with('error', 'Shipping information missing. Please fill in your shipping details.');
        }

        // Start database transaction
        DB::beginTransaction();

        try {
            // Get cart items
            /** @var \App\Models\User $user */
            $user = Auth::user();

            $cartItems = $user->cartItems()
                ->with(['product'])
                ->get();

            // Check if cart has items
            if ($cartItems->isEmpty()) {
                return redirect()->route('cart.index')
                    ->with('error', 'Your cart is empty. Please add products before checkout.');
            }

            // Calculate cart total
            $totalAmount = $cartItems->sum(function ($item) {
                return $item->quantity * ($item->product->sale_price ?? $item->product->price);
            });

            // Create order
            $order = Order::create([
                'user_id'           => Auth::id(),
                'total_amount'      => $totalAmount,
                'status'            => OrderStatus::PENDING->value,
                'shipping_address'  => $shippingAddress,
                'phone'             => $phone,
                'payment_method'    => $validated['payment_method'],
                'payment_status'    => PaymentStatus::PENDING->value,
            ]);

            $order->forceFill([
                'payment_reference' => $order->uuid,
            ])->save();

            // Create order items and update product stock
            foreach ($cartItems as $cartItem) {
                $product    = $cartItem->product;
                $price      = $product->sale_price ?? $product->price;

                // Validate stock availability
                if ($product->stock < $cartItem->quantity) {
                    throw new \Exception("Not enough stock for {$product->name}. Available: {$product->stock}");
                }

                // Create order item
                $order->orderItems()->create([
                    'product_id'    => $cartItem->product_id,
                    'quantity'      => $cartItem->quantity,
                    'price'         => $price,
                ]);

                // Update product stock
                $product->decrement('stock', $cartItem->quantity);
            }

            $paymentMethod = $validated['payment_method'];

            if ($paymentMethod === 'bank_transfer') {
                $uuidFragment = strtoupper(str_replace('-', '', $order->uuid));
                $transactionId = 'ORD-' . substr($uuidFragment, 0, 20);

                $qr = $this->bakongService->generate($transactionId, (float) $totalAmount);

                $order->forceFill([
                    'transaction_id' => $transactionId,
                    'payment_reference' => $transactionId,
                    'bakong_md5' => $qr['md5'],
                    'bakong_qr_payload' => $qr['payload'],
                    'payment_meta' => [
                        'bakong' => [
                            'md5' => $qr['md5'],
                            'generated_at' => now()->toIso8601String(),
                            'expiration_timestamp' => $qr['expires_at'] ?? null,
                        ],
                    ],
                ])->save();
            }

            // Clear cart
            $user->cartItems()->delete();

            // Clear checkout session
            session()->forget('checkout');

            // Notify admins about the new order
            $admins = \App\Models\User::role([
                \App\Enums\RolesEnum::SUPER_ADMIN->value,
                \App\Enums\RolesEnum::ADMIN->value,
                \App\Enums\RolesEnum::MANAGER->value
            ])->get();

            foreach ($admins as $admin) {
                $admin->notify(new \App\Notifications\NewOrderNotification($order));
            }

            // Commit transaction
            DB::commit();

            if ($paymentMethod === 'bank_transfer') {
                return redirect()->route('checkout.bank-transfer', $order->uuid);
            }

            // Redirect to confirmation page
            return redirect()->route('checkout.confirmation', $order->uuid);

        } catch (\Exception $e) {
            // Rollback transaction on error
            DB::rollBack();

            return redirect()->back()
                ->with('error', 'Error processing your order: ' . $e->getMessage());
        }
    }

    /**
     * Show order confirmation
     *
     * @param  string  $uuid
     * @return \Inertia\Response|\Illuminate\Http\RedirectResponse
     */
    public function confirmation($uuid)
    {
        $order = Order::where('uuid', $uuid)
            ->where('user_id', Auth::id())
            ->with(['orderItems.product.primaryImage'])
            ->first();

        if (!$order) {
            return redirect()->route('index')
                ->with('error', 'Order not found.');
        }

        return Inertia::render('Web/Checkout/Confirmation', [
            'order' => $order
        ]);
    }
}
