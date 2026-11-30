<?php

namespace App\Gateways;

use App\Interfaces\PaymentGatewayInterface;
use App\Models\Order;
use App\Services\MercadoPagoService;

class MercadoPagoGateway implements PaymentGatewayInterface
{
    protected MercadoPagoService $service;

    public function __construct(MercadoPagoService $service)
    {
        $this->service = $service;
    }

    public function createPayment(Order $order, array $paymentData = []): array
    {
        $billingType = match ($order->payment_method) {
            'pix' => 'PIX',
            'boleto' => 'BOLETO',
            'credit_card' => 'CREDIT_CARD',
            default => throw new \Exception('Método de pagamento inválido.'),
        };

        $creditCardInfo = null;
        if ($billingType === 'CREDIT_CARD') {
            $rawExpiry = trim($paymentData['card_expiry'] ?? '');
            $expiryParts = preg_split('/[\/\s-]+/', $rawExpiry);
            $month = str_pad($expiryParts[0] ?? '12', 2, '0', STR_PAD_LEFT);
            $yearRaw = $expiryParts[1] ?? date('y');
            $year = strlen($yearRaw) === 2 ? '20' . $yearRaw : $yearRaw;

            $creditCardInfo = [
                'holderName' => $paymentData['card_holder'] ?? ($order->user?->name ?? 'Cliente'),
                'number' => preg_replace('/\D/', '', $paymentData['card_number'] ?? ''),
                'expiryMonth' => $month,
                'expiryYear' => $year,
                'ccv' => $paymentData['card_cvv'] ?? '',
                'installments' => $paymentData['installments'] ?? 1,
                'token' => $paymentData['card_token'] ?? null,
                'addressInfo' => $order->address_info ?? [],
            ];
        }

        $response = $this->service->createPayment($order, $billingType, $creditCardInfo);

        $pointOfInteraction = $response['point_of_interaction'] ?? [];
        $transactionData = $pointOfInteraction['transaction_data'] ?? [];

        $pixQrCode = $transactionData['qr_code_base64'] ?? null;
        $pixCopyPaste = $transactionData['qr_code'] ?? null;
        $ticketUrl = $transactionData['ticket_url'] ?? null;
        $bankSlipUrl = $response['transaction_details']['external_resource_url'] ?? $ticketUrl;

        return [
            'success' => true,
            'gateway' => 'mercadopago',
            'payment_id' => (string) ($response['id'] ?? ''),
            'status' => $response['status'] ?? 'pending',
            'invoice_url' => $ticketUrl ?? $bankSlipUrl,
            'pix_qr_code' => $pixQrCode,
            'pix_copy_paste' => $pixCopyPaste,
            'bank_slip_url' => $bankSlipUrl,
            'raw_response' => $response,
        ];
    }

    public function getPayment($paymentId): ?array
    {
        return $this->service->getPayment($paymentId);
    }

    public function refundPayment($paymentId, $amount, $reason): array
    {
        return $this->service->refundPayment($paymentId, $amount, $reason);
    }

    public function getService(): MercadoPagoService
    {
        return $this->service;
    }
}
