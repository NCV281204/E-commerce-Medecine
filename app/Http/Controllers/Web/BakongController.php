<?php

namespace App\Http\Controllers\Web;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Bakong\BakongService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;

class BakongController extends Controller
{
    public function __construct(private readonly BakongService $bakongService)
    {
    }

    public function show(Order $order): Response
    {
        $this->ensureOrderOwner($order);

        if ($order->payment_method !== 'bank_transfer') {
            abort(404);
        }

        $order->loadMissing(['orderItems.product.primaryImage']);

        $qrDataUri = $order->bakong_qr_payload
            ? $this->bakongService->payloadToDataUri($order->bakong_qr_payload)
            : null;

        return Inertia::render('Web/Checkout/BankTransfer', [
            'order' => $order,
            'qr' => [
                'data_uri' => $qrDataUri,
                'payload' => $order->bakong_qr_payload,
                'md5' => $order->bakong_md5,
            ],
            'pollUrl' => route('checkout.bank-transfer.status', $order->uuid),
            'confirmationUrl' => route('checkout.confirmation', $order->uuid),
            'pollInterval' => (int) config('bakong.poll_interval_seconds', 20),
        ]);
    }

    public function status(Order $order): JsonResponse
    {
        $this->ensureOrderOwner($order);

        if ($order->payment_method !== 'bank_transfer') {
            abort(404);
        }

        if ($order->payment_status === PaymentStatus::PAID->value) {
            return $this->statusResponse($order, false);
        }

        if (blank($order->bakong_md5)) {
            return response()->json([
                'payment_status' => $order->payment_status,
                'order_status' => $order->status,
                'paid' => false,
                'message' => 'Missing Bakong payment reference.',
            ], 422);
        }

        try {
            $result = $this->bakongService->check($order->bakong_md5);

            $meta = $order->payment_meta ?? [];
            $bakongMeta = $meta['bakong'] ?? [];
            $bakongMeta['last_checked_at'] = now()->toIso8601String();
            $bakongMeta['last_response'] = $result['raw'] ?? null;
            $bakongMeta['last_diagnostic'] = $result['diagnostic'] ?? null;

            if ($result['paid'] ?? false) {
                $order->forceFill([
                    'payment_status' => PaymentStatus::PAID->value,
                    'status' => OrderStatus::PROCESSING->value,
                    'bakong_paid_at' => now(),
                ]);
                $bakongMeta['verified_at'] = now()->toIso8601String();
                
                Log::info('Bakong payment verified', [
                    'order_id' => $order->id,
                    'order_uuid' => $order->uuid,
                    'md5' => $order->bakong_md5,
                    'diagnostic' => $result['diagnostic'] ?? null,
                ]);
            } else {
                // Log why payment wasn't detected as paid
                $diagnostic = $result['diagnostic'] ?? [];
                Log::debug('Bakong payment not yet received', [
                    'order_id' => $order->id,
                    'order_uuid' => $order->uuid,
                    'md5' => $order->bakong_md5,
                    'response_code' => $diagnostic['response_code'] ?? null,
                    'has_hash' => $diagnostic['has_hash'] ?? false,
                    'response_message' => $diagnostic['response_message'] ?? null,
                ]);
            }

            $meta['bakong'] = $bakongMeta;
            $order->payment_meta = $meta;
            $order->save();
        } catch (\Throwable $exception) {
            Log::error('Bakong payment check failed', [
                'order_id' => $order->id,
                'order_uuid' => $order->uuid,
                'md5' => $order->bakong_md5,
                'error' => $exception->getMessage(),
                'trace' => $exception->getTraceAsString(),
            ]);

            return response()->json([
                'payment_status' => $order->payment_status,
                'order_status' => $order->status,
                'paid' => false,
                'message' => $exception->getMessage(),
            ], 500);
        }

        $order->refresh();

        return $this->statusResponse($order, true);
    }

    private function ensureOrderOwner(Order $order): void
    {
        if ($order->user_id !== Auth::id()) {
            abort(403);
        }
    }

    private function statusResponse(Order $order, bool $refreshed): JsonResponse
    {
        return response()->json([
            'payment_status' => $order->payment_status,
            'order_status' => $order->status,
            'paid' => $order->payment_status === PaymentStatus::PAID->value,
            'refreshed' => $refreshed,
            'timestamp' => now()->toIso8601String(),
        ]);
    }
}
