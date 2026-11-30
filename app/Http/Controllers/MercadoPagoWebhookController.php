<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Setting;
use App\Services\MercadoPagoService;
use App\Services\OrderPaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class MercadoPagoWebhookController extends Controller
{
    protected MercadoPagoService $service;

    public function __construct(MercadoPagoService $service)
    {
        $this->service = $service;
    }

    public function handle(Request $request)
    {
        Log::info('Mercado Pago Webhook Received', [
            'action' => $request->input('action'),
            'type' => $request->input('type'),
            'data_id' => $request->input('data.id') ?? $request->input('id'),
            'query' => $request->query(),
        ]);

        $type = $request->input('type') ?? $request->input('topic') ?? $request->query('topic') ?? $request->query('type');
        $paymentId = $request->input('data.id') 
            ?? $request->input('id') 
            ?? $request->query('data_id') 
            ?? $request->query('id');

        // Optional signature verification if webhook secret is configured
        $secret = Setting::get('mercadopago_webhook_secret', config('services.mercadopago.webhook_secret'));
        if ($secret && $request->header('x-signature')) {
            $xSignature = $request->header('x-signature');
            $parts = [];
            foreach (explode(',', $xSignature) as $param) {
                $item = explode('=', trim($param), 2);
                if (count($item) === 2) {
                    $parts[$item[0]] = $item[1];
                }
            }

            $ts = $parts['ts'] ?? null;
            $v1 = $parts['v1'] ?? null;

            if ($ts && $v1) {
                $dataId = (string) $paymentId;
                $manifest = "id:{$dataId};request-id:" . $request->header('x-request-id') . ";ts:{$ts};";
                $calculated = hash_hmac('sha256', $manifest, $secret);
                if (!hash_equals($calculated, $v1)) {
                    Log::warning('Mercado Pago Webhook: Signature verification failed');
                }
            }
        }

        // If not a payment event or no payment ID, acknowledge and ignore
        if (!in_array($type, ['payment', null]) && !str_starts_with((string) $request->input('action'), 'payment')) {
            Log::info("Mercado Pago Webhook: Ignored event of type [{$type}]");
            return response()->json(['status' => 'ignored']);
        }

        if (empty($paymentId)) {
            Log::warning('Mercado Pago Webhook: No payment ID found in payload');
            return response()->json(['error' => 'Payment ID missing'], 400);
        }

        // Query payment details directly from Mercado Pago API to ensure authenticity
        $payment = $this->service->getPayment($paymentId);

        if (!$payment) {
            Log::warning("Mercado Pago Webhook: Could not retrieve payment [{$paymentId}] from API");
            return response()->json(['error' => 'Payment not found in gateway'], 404);
        }

        $externalReference = $payment['external_reference'] ?? null;
        $order = null;

        if ($externalReference) {
            $order = Order::where('order_number', $externalReference)->first();
            if (!$order && is_numeric($externalReference)) {
                $order = Order::find($externalReference);
            }
        }

        if (!$order) {
            $order = Order::where('payment_id', (string) $paymentId)->first();
        }

        if (!$order) {
            Log::warning('Mercado Pago Webhook: Order not found for payment', [
                'payment_id' => $paymentId,
                'external_reference' => $externalReference,
            ]);
            return response()->json(['error' => 'Order not found'], 404);
        }

        $mpStatus = strtolower($payment['status'] ?? '');
        $previousStatus = $order->status;

        Log::info("Mercado Pago Webhook: Processing order #{$order->order_number} status [{$mpStatus}]");

        if ($mpStatus === 'approved') {
            $order->update([
                'payment_id' => (string) $paymentId,
                'payment_gateway' => 'mercadopago',
            ]);

            OrderPaymentService::finalize($order);

            $order->recordHistory(
                action: 'payment_approved',
                title: 'Pagamento Aprovado no Mercado Pago',
                description: "Pagamento aprovado via Mercado Pago (ID: {$paymentId}).",
                metadata: [
                    'gateway' => 'mercadopago',
                    'payment_id' => $paymentId,
                    'status' => $mpStatus,
                ],
                user: null,
                actorName: 'Webhook Mercado Pago'
            );
        } elseif (in_array($mpStatus, ['refunded', 'charged_back'])) {
            if (!in_array($previousStatus, ['cancelled', 'refunded'])) {
                try {
                    $order->restoreStock();
                    Log::info("Mercado Pago Webhook: Stock restored for order #{$order->order_number}");
                } catch (\Throwable $e) {
                    Log::error("Mercado Pago Webhook: Failed to restore stock: " . $e->getMessage());
                }
            }

            $order->update([
                'status' => 'refunded',
                'payment_id' => (string) $paymentId,
                'payment_gateway' => 'mercadopago',
            ]);

            $order->recordHistory(
                action: 'refund_processed',
                title: 'Estorno / Reembolso Confirmado',
                description: "Estorno de pagamento processado e confirmado no Mercado Pago (ID: {$paymentId}).",
                metadata: [
                    'gateway' => 'mercadopago',
                    'payment_id' => $paymentId,
                    'status' => $mpStatus,
                    'from' => $previousStatus,
                    'to' => 'refunded',
                ],
                user: null,
                actorName: 'Webhook Mercado Pago'
            );
        } elseif (in_array($mpStatus, ['cancelled', 'rejected'])) {
            if ($previousStatus === 'pending') {
                try {
                    $order->restoreStock();
                } catch (\Throwable $e) {}

                $order->update([
                    'status' => 'cancelled',
                    'payment_id' => (string) $paymentId,
                    'payment_gateway' => 'mercadopago',
                ]);

                $order->recordHistory(
                    action: 'status_changed',
                    title: 'Pagamento Cancelado / Rejeitado',
                    description: "Pagamento recusado ou cancelado no Mercado Pago (Status: {$mpStatus}, ID: {$paymentId}).",
                    metadata: [
                        'gateway' => 'mercadopago',
                        'payment_id' => $paymentId,
                        'status' => $mpStatus,
                    ],
                    user: null,
                    actorName: 'Webhook Mercado Pago'
                );
            }
        }

        return response()->json(['status' => 'ok', 'order' => $order->order_number]);
    }
}
