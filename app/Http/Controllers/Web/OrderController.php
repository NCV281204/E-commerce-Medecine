<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Bakong\BakongService;
use Inertia\Inertia;

class OrderController extends Controller
{
    public function __construct(private readonly BakongService $bakongService)
    {
    }

    /**
     * Display a listing of the customer's orders.
     *
     * @return \Inertia\Response
     */
    public function index()
    {
        $orders = auth()->user()->orders()
            ->with(['orderItems.product.primaryImage'])
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return Inertia::render('Web/Orders/Index', [
            'orders' => $orders
        ]);
    }

    /**
     * Display the specified order.
     *
     * @param  string  $uuid
     * @return \Inertia\Response|\Illuminate\Http\RedirectResponse
     */
    public function show($uuid)
    {
        $order = Order::where('uuid', $uuid)
            ->where('user_id', auth()->id())
            ->with(['orderItems.product.primaryImage'])
            ->first();

        if (!$order) {
            return redirect()->route('orders.index')
                ->with('error', 'Order not found.');
        }

        // Generate QR code data URI if payment method is bank_transfer and QR payload exists
        $qrDataUri = null;
        if ($order->payment_method === 'bank_transfer' && $order->bakong_qr_payload) {
            $qrDataUri = $this->bakongService->payloadToDataUri($order->bakong_qr_payload);
        }

        return Inertia::render('Web/Orders/Show', [
            'order' => $order,
            'qrDataUri' => $qrDataUri,
        ]);
    }
}
