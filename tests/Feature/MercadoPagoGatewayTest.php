<?php

namespace Tests\Feature;

use App\Gateways\AsaasGateway;
use App\Gateways\MercadoPagoGateway;
use App\Interfaces\PaymentGatewayInterface;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Services\MercadoPagoService;
use App\Services\PaymentGatewayManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MercadoPagoGatewayTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $customer;
    protected Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('Super Admin');
        Role::findOrCreate('Customer');

        $this->admin = User::factory()->create([
            'email' => 'admin_mp@test.com',
            'cpf' => '11122233344',
            'phone' => '61999998888',
        ]);
        $this->admin->assignRole('Super Admin');

        $this->customer = User::factory()->create([
            'email' => 'cliente_mp@test.com',
            'cpf' => '55566677788',
            'phone' => '61988887777',
        ]);
        $this->customer->assignRole('Customer');

        $this->category = Category::create([
            'name' => 'Tênis MP Test',
            'slug' => 'tenis-mp-test',
        ]);

        Setting::set('mercadopago_access_token', 'TEST-fake-access-token');
        Setting::set('mercadopago_public_key', 'TEST-fake-public-key');
        Setting::set('mercadopago_webhook_secret', 'fake-webhook-secret');
    }

    public function test_payment_gateway_manager_resolves_configured_gateway()
    {
        $manager = app(PaymentGatewayManager::class);

        // Default should be asaas
        Setting::set('payment_gateway', 'asaas');
        $gateway = $manager->gateway();
        $this->assertInstanceOf(AsaasGateway::class, $gateway);

        // Switch to mercadopago
        Setting::set('payment_gateway', 'mercadopago');
        $gateway = $manager->gateway();
        $this->assertInstanceOf(MercadoPagoGateway::class, $gateway);

        // Resolves via PaymentGatewayInterface container binding
        $interfaceInstance = app(PaymentGatewayInterface::class);
        $this->assertInstanceOf(MercadoPagoGateway::class, $interfaceInstance);
    }

    public function test_manager_resolves_gateway_for_order()
    {
        $manager = app(PaymentGatewayManager::class);

        $orderMp = Order::create([
            'user_id' => $this->customer->id,
            'order_number' => 'ORD-MP-001',
            'status' => 'pending',
            'subtotal' => 200,
            'shipping_amount' => 20,
            'total_amount' => 220,
            'payment_method' => 'pix',
            'payment_gateway' => 'mercadopago',
            'payment_id' => '123456789',
        ]);

        $orderAsaas = Order::create([
            'user_id' => $this->customer->id,
            'order_number' => 'ORD-ASAAS-001',
            'status' => 'pending',
            'subtotal' => 200,
            'shipping_amount' => 20,
            'total_amount' => 220,
            'payment_method' => 'pix',
            'payment_gateway' => 'asaas',
            'payment_id' => 'pay_99887766',
        ]);

        $this->assertInstanceOf(MercadoPagoGateway::class, $manager->forOrder($orderMp));
        $this->assertInstanceOf(AsaasGateway::class, $manager->forOrder($orderAsaas));
    }

    public function test_mercadopago_gateway_creates_pix_payment()
    {
        Http::fake([
            'https://api.mercadopago.com/v1/payments' => Http::response([
                'id' => 987654321,
                'status' => 'pending',
                'point_of_interaction' => [
                    'transaction_data' => [
                        'qr_code_base64' => 'base64_pix_qr_code_image_string',
                        'qr_code' => '00020126580014br.gov.bcb.pix...',
                        'ticket_url' => 'https://www.mercadopago.com.br/payments/987654321/ticket',
                    ],
                ],
            ], 200),
        ]);

        $order = Order::create([
            'user_id' => $this->customer->id,
            'order_number' => 'ORD-PIX-MP',
            'status' => 'pending',
            'subtotal' => 250,
            'shipping_amount' => 0,
            'total_amount' => 250,
            'payment_method' => 'pix',
            'address_info' => [
                'street' => 'Rua das Flores',
                'number' => '100',
                'zip_code' => '70000-000',
                'city' => 'Brasília',
                'state' => 'DF',
            ],
        ]);

        $gateway = app(MercadoPagoGateway::class);
        $result = $gateway->createPayment($order);

        $this->assertTrue($result['success']);
        $this->assertEquals('mercadopago', $result['gateway']);
        $this->assertEquals('987654321', $result['payment_id']);
        $this->assertEquals('pending', $result['status']);
        $this->assertEquals('base64_pix_qr_code_image_string', $result['pix_qr_code']);
        $this->assertEquals('00020126580014br.gov.bcb.pix...', $result['pix_copy_paste']);
    }

    public function test_mercadopago_gateway_creates_credit_card_payment()
    {
        Http::fake([
            'https://api.mercadopago.com/v1/card_tokens*' => Http::response([
                'id' => 'card_tok_123456',
            ], 200),
            'https://api.mercadopago.com/v1/payments' => Http::response([
                'id' => 888777666,
                'status' => 'approved',
            ], 200),
        ]);

        $order = Order::create([
            'user_id' => $this->customer->id,
            'order_number' => 'ORD-CC-MP',
            'status' => 'pending',
            'subtotal' => 300,
            'shipping_amount' => 30,
            'total_amount' => 330,
            'payment_method' => 'credit_card',
            'address_info' => [
                'street' => 'Av. Paulista',
                'number' => '1500',
                'zip_code' => '01310-100',
                'city' => 'São Paulo',
                'state' => 'SP',
            ],
        ]);

        $gateway = app(MercadoPagoGateway::class);
        $result = $gateway->createPayment($order, [
            'card_holder' => 'TEST USER',
            'card_number' => '4111111111111111',
            'card_expiry' => '12/28',
            'card_cvv' => '123',
            'installments' => 3,
        ]);

        $this->assertTrue($result['success']);
        $this->assertEquals('mercadopago', $result['gateway']);
        $this->assertEquals('888777666', $result['payment_id']);
        $this->assertEquals('approved', $result['status']);
    }

    public function test_mercadopago_webhook_approves_and_finalizes_order()
    {
        $order = Order::create([
            'user_id' => $this->customer->id,
            'order_number' => 'ORD-WEBHOOK-MP',
            'status' => 'pending',
            'subtotal' => 199.90,
            'shipping_amount' => 15.00,
            'total_amount' => 214.90,
            'payment_method' => 'pix',
            'payment_id' => '777666555',
            'payment_gateway' => 'mercadopago',
        ]);

        Http::fake([
            'https://api.mercadopago.com/v1/payments/777666555' => Http::response([
                'id' => 777666555,
                'status' => 'approved',
                'external_reference' => 'ORD-WEBHOOK-MP',
            ], 200),
        ]);

        $response = $this->postJson(route('webhooks.mercadopago'), [
            'action' => 'payment.updated',
            'type' => 'payment',
            'data' => [
                'id' => '777666555',
            ],
        ]);

        $response->assertStatus(200);
        $response->assertJson(['status' => 'ok', 'order' => 'ORD-WEBHOOK-MP']);

        $order->refresh();
        $this->assertEquals('paid', $order->status);
        $this->assertTrue($order->histories()->where('action', 'payment_approved')->exists());
    }

    public function test_mercadopago_webhook_restores_stock_on_refund()
    {
        $product = Product::create([
            'name' => 'Tênis Estoque MP',
            'slug' => 'tenis-estoque-mp',
            'price' => 150.00,
            'stock' => 10,
            'category_id' => $this->category->id,
            'is_active' => true,
        ]);

        $order = Order::create([
            'user_id' => $this->customer->id,
            'order_number' => 'ORD-REFUND-MP',
            'status' => 'paid',
            'stock_restored' => false,
            'subtotal' => 150.00,
            'shipping_amount' => 0.00,
            'total_amount' => 150.00,
            'payment_method' => 'pix',
            'payment_id' => '555444333',
            'payment_gateway' => 'mercadopago',
        ]);

        $order->items()->create([
            'product_id' => $product->id,
            'quantity' => 2,
            'price' => 150.00,
        ]);

        Http::fake([
            'https://api.mercadopago.com/v1/payments/555444333' => Http::response([
                'id' => 555444333,
                'status' => 'refunded',
                'external_reference' => 'ORD-REFUND-MP',
            ], 200),
        ]);

        $response = $this->postJson(route('webhooks.mercadopago'), [
            'type' => 'payment',
            'data' => [
                'id' => '555444333',
            ],
        ]);

        $response->assertStatus(200);

        $order->refresh();
        $this->assertEquals('refunded', $order->status);
        $this->assertTrue($order->stock_restored);
        $this->assertEquals(12, $product->fresh()->stock);
        $this->assertTrue($order->histories()->where('action', 'refund_processed')->exists());
    }

    public function test_admin_settings_updates_mercadopago_credentials_and_active_gateway()
    {
        $response = $this->actingAs($this->admin)->put(route('admin.settings.update'), [
            'payment_gateway' => 'mercadopago',
            'mercadopago_access_token' => 'APP_USR-new-prod-token',
            'mercadopago_public_key' => 'APP_USR-new-public-key',
            'mercadopago_webhook_secret' => 'new-secret-123',
        ]);

        $response->assertRedirect();

        $this->assertEquals('mercadopago', Setting::get('payment_gateway'));
        $this->assertEquals('APP_USR-new-prod-token', Setting::get('mercadopago_access_token'));
        $this->assertEquals('APP_USR-new-public-key', Setting::get('mercadopago_public_key'));
        $this->assertEquals('new-secret-123', Setting::get('mercadopago_webhook_secret'));
    }

    public function test_order_refund_controller_uses_mercadopago_for_mp_order()
    {
        Http::fake([
            'https://api.mercadopago.com/v1/payments/999111222/refunds' => Http::response([
                'id' => 12345,
                'status' => 'approved',
            ], 200),
        ]);

        $order = Order::create([
            'user_id' => $this->customer->id,
            'order_number' => 'ORD-REFUND-ACTION',
            'status' => 'paid',
            'subtotal' => 100,
            'shipping_amount' => 10,
            'total_amount' => 110,
            'payment_method' => 'pix',
            'payment_id' => '999111222',
            'payment_gateway' => 'mercadopago',
        ]);

        $response = $this->actingAs($this->admin)->post(route('admin.orders.refund', $order), [
            'reason' => 'Cliente solicitou cancelamento e estorno',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $order->refresh();
        $this->assertEquals('refunded', $order->status);
        $this->assertTrue($order->histories()->where('action', 'refund_requested')->exists());
    }

    public function test_checkout_process_uses_mercadopago_when_active()
    {
        Setting::set('payment_gateway', 'mercadopago');

        Http::fake([
            'https://api.mercadopago.com/v1/payments' => Http::response([
                'id' => 11223344,
                'status' => 'pending',
                'point_of_interaction' => [
                    'transaction_data' => [
                        'qr_code_base64' => 'base64_qr',
                        'qr_code' => 'payload_copia_cola',
                    ],
                ],
            ], 200),
        ]);

        $product = Product::create([
            'name' => 'Tênis Checkout MP Flow',
            'slug' => 'tenis-checkout-mp-flow',
            'price' => 180.00,
            'stock' => 5,
            'category_id' => $this->category->id,
            'is_active' => true,
        ]);

        $cart = [
            $product->id => [
                'product_id' => $product->id,
                'name' => $product->name,
                'price' => 180.00,
                'quantity' => 1,
                'image' => null,
            ],
        ];

        $response = $this->actingAs($this->customer)
            ->withSession(['cart' => $cart])
            ->post(route('checkout.process'), [
                'payment_method' => 'pix',
                'shipping_amount' => 10,
                'shipping_label' => 'Entrega Padrão',
                'address' => [
                    'street' => 'Rua Teste',
                    'number' => '12',
                    'zip_code' => '70000-000',
                    'neighborhood' => 'Asa Norte',
                    'city' => 'Brasília',
                    'state' => 'DF',
                ],
            ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('orders', [
            'payment_gateway' => 'mercadopago',
            'payment_id' => '11223344',
            'status' => 'pending',
        ]);
    }

    public function test_checkout_check_status_checks_mercadopago_when_mp_order()
    {
        $order = Order::create([
            'user_id' => $this->customer->id,
            'order_number' => 'ORD-STATUS-MP',
            'status' => 'pending',
            'subtotal' => 180,
            'shipping_amount' => 10,
            'total_amount' => 190,
            'payment_method' => 'pix',
            'payment_gateway' => 'mercadopago',
            'payment_id' => '99887711',
        ]);

        Http::fake([
            'https://api.mercadopago.com/v1/payments/99887711' => Http::response([
                'id' => 99887711,
                'status' => 'approved',
                'external_reference' => 'ORD-STATUS-MP',
            ], 200),
        ]);

        $response = $this->actingAs($this->customer)->getJson(route('checkout.status', $order));

        $response->assertStatus(200);
        $response->assertJson([
            'paid' => true,
            'status' => 'paid',
        ]);

        $order->refresh();
        $this->assertEquals('paid', $order->status);
    }
}
