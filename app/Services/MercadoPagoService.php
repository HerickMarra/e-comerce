<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MercadoPagoService
{
    protected string $baseUrl = 'https://api.mercadopago.com';
    protected ?string $accessToken;
    protected ?string $publicKey;
    protected ?string $webhookSecret;

    public function __construct()
    {
        $this->accessToken = Setting::get('mercadopago_access_token', config('services.mercadopago.access_token'));
        $this->publicKey = Setting::get('mercadopago_public_key', config('services.mercadopago.public_key'));
        $this->webhookSecret = Setting::get('mercadopago_webhook_secret', config('services.mercadopago.webhook_secret'));
    }

    public function getAccessToken(): ?string
    {
        return $this->accessToken;
    }

    public function getPublicKey(): ?string
    {
        return $this->publicKey;
    }

    public function getWebhookSecret(): ?string
    {
        return $this->webhookSecret;
    }

    /**
     * Create a payment charge via Mercado Pago.
     * 
     * @param Order $order
     * @param string $billingType (PIX, BOLETO, CREDIT_CARD)
     * @param array|null $creditCardInfo
     * @return array
     * @throws \Exception
     */
    public function createPayment(Order $order, string $billingType, ?array $creditCardInfo = null): array
    {
        if (empty($this->accessToken)) {
            throw new \Exception('Chave de Acesso do Mercado Pago (Access Token) não configurada.');
        }

        $storeName = Setting::get('store_name', config('app.name', 'Denner Tênis'));
        $userName = $order->user?->name ?? 'Cliente';
        $nameParts = explode(' ', trim($userName), 2);
        $firstName = $nameParts[0] ?? 'Cliente';
        $lastName = $nameParts[1] ?? 'Cliente';

        $cpf = preg_replace('/\D/', '', $order->user?->cpf ?? ($order->address_info['cpf'] ?? ''));
        $email = $order->user?->email ?? ($order->address_info['email'] ?? 'cliente@loja.com.br');

        $payload = [
            'transaction_amount' => (float) $order->total_amount,
            'description' => "Pedido #{$order->order_number} - {$storeName}",
            'external_reference' => (string) $order->order_number,
            'payer' => [
                'email' => $email,
                'first_name' => $firstName,
                'last_name' => $lastName,
                'identification' => [
                    'type' => 'CPF',
                    'number' => $cpf,
                ],
            ],
            'notification_url' => url('/webhooks/mercadopago'),
        ];

        if ($billingType === 'PIX') {
            $payload['payment_method_id'] = 'pix';
        } elseif ($billingType === 'BOLETO') {
            $payload['payment_method_id'] = 'bolbradesco';
            $addr = $order->address_info ?? [];
            $payload['payer']['address'] = [
                'zip_code' => preg_replace('/\D/', '', $addr['zip_code'] ?? $addr['zip'] ?? '00000000'),
                'street_name' => $addr['street'] ?? 'Rua Principal',
                'street_number' => $addr['number'] ?? 'S/N',
                'neighborhood' => $addr['neighborhood'] ?? 'Centro',
                'city' => $addr['city'] ?? 'São Paulo',
                'federal_unit' => strtoupper($addr['state'] ?? 'SP'),
            ];
        } elseif ($billingType === 'CREDIT_CARD' && $creditCardInfo) {
            $cardNumber = preg_replace('/\D/', '', $creditCardInfo['number'] ?? '');
            $cardToken = $creditCardInfo['token'] ?? null;

            if (!$cardToken && !empty($cardNumber)) {
                $cardToken = $this->createCardToken([
                    'card_number' => $cardNumber,
                    'cardholder' => [
                        'name' => $creditCardInfo['holderName'] ?? $userName,
                        'identification' => [
                            'type' => 'CPF',
                            'number' => $cpf,
                        ],
                    ],
                    'expiration_month' => (int) ($creditCardInfo['expiryMonth'] ?? 12),
                    'expiration_year' => (int) ($creditCardInfo['expiryYear'] ?? date('Y')),
                    'security_code' => $creditCardInfo['ccv'] ?? '',
                ]);
            }

            if (!$cardToken) {
                throw new \Exception('Não foi possível gerar o token do cartão no Mercado Pago.');
            }

            $brand = $this->detectBrand($cardNumber);
            $installments = max(1, (int) ($creditCardInfo['installments'] ?? 1));

            $payload['token'] = $cardToken;
            $payload['installments'] = $installments;
            $payload['payment_method_id'] = $brand;
        } else {
            throw new \Exception("Método de cobrança {$billingType} não suportado pelo Mercado Pago.");
        }

        Log::info('Mercado Pago Create Payment Request', [
            'order_id' => $order->id,
            'order_number' => $order->order_number,
            'billing_type' => $billingType,
            'amount' => $order->total_amount,
        ]);

        $response = $this->request()->post('/v1/payments', $payload);

        if ($response->successful()) {
            $data = $response->json();
            Log::info('Mercado Pago Payment Created Successfully', [
                'order_id' => $order->id,
                'payment_id' => $data['id'] ?? null,
                'status' => $data['status'] ?? null,
            ]);
            return $data;
        }

        $errorMsg = $response->json('message') 
            ?? ($response->json('cause')[0]['description'] ?? null)
            ?? 'Erro desconhecido ao processar pagamento no Mercado Pago';

        Log::error('Mercado Pago Create Payment Failed', [
            'order_id' => $order->id,
            'status' => $response->status(),
            'response' => $response->json(),
        ]);

        throw new \Exception('Erro Mercado Pago: ' . $errorMsg);
    }

    /**
     * Create a card token for credit card transactions.
     *
     * @param array $cardData
     * @return string|null
     */
    public function createCardToken(array $cardData): ?string
    {
        try {
            $response = $this->request()->post('/v1/card_tokens', $cardData);
            if ($response->successful()) {
                return $response->json('id');
            }

            Log::error('Mercado Pago Create Card Token Failed', [
                'status' => $response->status(),
                'response' => $response->json(),
            ]);
        } catch (\Throwable $e) {
            Log::error('Mercado Pago Card Token Exception: ' . $e->getMessage());
        }

        return null;
    }

    /**
     * Get payment details by ID.
     *
     * @param string|int $paymentId
     * @return array|null
     */
    public function getPayment($paymentId): ?array
    {
        try {
            $response = $this->request()->get("/v1/payments/{$paymentId}");
            if ($response->successful()) {
                return $response->json();
            }

            Log::error('Mercado Pago Get Payment Failed', [
                'payment_id' => $paymentId,
                'status' => $response->status(),
                'response' => $response->json(),
            ]);
        } catch (\Throwable $e) {
            Log::error('Mercado Pago Get Payment Exception: ' . $e->getMessage());
        }

        return null;
    }

    /**
     * Refund a payment charge.
     *
     * @param string|int $paymentId
     * @param float|null $amount
     * @param string|null $reason
     * @return array
     * @throws \Exception
     */
    public function refundPayment($paymentId, ?float $amount = null, ?string $reason = null): array
    {
        $payload = [];
        if ($amount !== null && $amount > 0) {
            $payload['amount'] = (float) $amount;
        }

        Log::info('Mercado Pago Refund Request', [
            'payment_id' => $paymentId,
            'payload' => $payload,
            'reason' => $reason,
        ]);

        $response = $this->request()->post("/v1/payments/{$paymentId}/refunds", $payload);

        if ($response->successful()) {
            Log::info('Mercado Pago Refund Success', [
                'payment_id' => $paymentId,
                'response' => $response->json(),
            ]);
            return $response->json();
        }

        $errorMsg = $response->json('message') 
            ?? ($response->json('cause')[0]['description'] ?? null)
            ?? 'Erro ao solicitar estorno no Mercado Pago';

        Log::error('Mercado Pago Refund Error', [
            'payment_id' => $paymentId,
            'response' => $response->json(),
        ]);

        throw new \Exception('Erro Mercado Pago Refund: ' . $errorMsg);
    }

    /**
     * Detect credit card brand from card number.
     *
     * @param string $cardNumber
     * @return string
     */
    public function detectBrand(string $cardNumber): string
    {
        $cleanNumber = preg_replace('/\D/', '', $cardNumber);

        // Elo
        if (preg_match('/^(4011(78|79)|43(1274|8935)|45(1416|7393|763(1|2))|50(4175|6699|67[0-7][0-9]|9000)|627780|63(6297|6368)|650(03([^4])|04([0-9])|05(0|1)|4([0-3][0-9]|8[5-9]|9[0-9])|5([0-2][0-9]|3[0-8])|9([2-6][0-9]|7[0-8]))|6516(5[2-9]|[6-7][0-9])|6550([0-1][0-9]|2[1-9]|3[0-9]|4[0-9]|5[0-8]))/', $cleanNumber)) {
            return 'elo';
        }

        // Hipercard
        if (preg_match('/^(606282\d{10}(\d{3})?)|^(3841\d{12})/', $cleanNumber)) {
            return 'hipercard';
        }

        // Visa
        if (preg_match('/^4\d{12}(\d{3})?$/', $cleanNumber)) {
            return 'visa';
        }

        // Mastercard
        if (preg_match('/^(5[1-5]\d{4}|222[1-9]\d{2}|22[3-9]\d{3}|2[3-6]\d{4}|27[0-1]\d{3}|2720\d{2})\d{10}$/', $cleanNumber)) {
            return 'master';
        }

        // American Express
        if (preg_match('/^3[47]\d{13}$/', $cleanNumber)) {
            return 'amex';
        }

        // Default fallback to master
        return 'master';
    }

    /**
     * Prepares Http client with Mercado Pago Authorization headers.
     */
    protected function request()
    {
        return Http::withHeaders([
            'Authorization' => 'Bearer ' . $this->accessToken,
            'Content-Type' => 'application/json',
            'User-Agent' => 'SistersEsportes-MercadoPago/1.0',
        ])->baseUrl($this->baseUrl);
    }
}
