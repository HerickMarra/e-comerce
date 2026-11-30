<?php

namespace App\Services;

use App\Gateways\AsaasGateway;
use App\Gateways\MercadoPagoGateway;
use App\Interfaces\PaymentGatewayInterface;
use App\Models\Order;
use App\Models\Setting;
use Illuminate\Contracts\Container\Container;

class PaymentGatewayManager
{
    protected Container $container;

    public function __construct(Container $container)
    {
        $this->container = $container;
    }

    /**
     * Get the active default payment gateway name.
     */
    public function getDefaultGatewayName(): string
    {
        $configured = Setting::get('payment_gateway', 'asaas');
        return in_array($configured, ['asaas', 'mercadopago']) ? $configured : 'asaas';
    }

    /**
     * Resolve a payment gateway instance by name or the configured default.
     */
    public function gateway(?string $name = null): PaymentGatewayInterface
    {
        $gatewayName = $name ?: $this->getDefaultGatewayName();

        return match ($gatewayName) {
            'mercadopago' => $this->container->make(MercadoPagoGateway::class),
            'asaas' => $this->container->make(AsaasGateway::class),
            default => $this->container->make(AsaasGateway::class),
        };
    }

    /**
     * Resolve the gateway that handled a specific order.
     */
    public function forOrder(Order $order): PaymentGatewayInterface
    {
        if (!empty($order->payment_gateway)) {
            return $this->gateway($order->payment_gateway);
        }

        // Fallback: Asaas IDs usually start with 'pay_'
        if (!empty($order->payment_id) && str_starts_with($order->payment_id, 'pay_')) {
            return $this->gateway('asaas');
        }

        // If numeric ID, typical for Mercado Pago payments
        if (!empty($order->payment_id) && is_numeric($order->payment_id)) {
            return $this->gateway('mercadopago');
        }

        return $this->gateway();
    }
}
