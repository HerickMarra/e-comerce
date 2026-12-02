<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\EnviaMaisService;
use App\Services\ImageOptimizationService;
use App\Services\MelhorEnvioService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SettingsController extends Controller
{
    public function index()
    {
        $settings = [
            // Payment Gateway
            'payment_gateway' => Setting::get('payment_gateway', 'asaas'),
            'asaas_url' => Setting::get('asaas_url', config('services.asaas.url')),
            'asaas_api_key' => Setting::get('asaas_api_key', config('services.asaas.key')),
            'asaas_webhook_token' => Setting::get('asaas_webhook_token'),
            'mercadopago_access_token' => Setting::get('mercadopago_access_token', config('services.mercadopago.access_token')),
            'mercadopago_public_key' => Setting::get('mercadopago_public_key', config('services.mercadopago.public_key')),
            'mercadopago_webhook_secret' => Setting::get('mercadopago_webhook_secret', config('services.mercadopago.webhook_secret')),

            // Shipping Provider & Melhor Envio
            'shipping_provider' => Setting::get('shipping_provider', 'melhorenvio'),
            'melhorenvio_token' => Setting::get('melhorenvio_token'),
            'melhorenvio_environment' => Setting::get('melhorenvio_environment', 'sandbox'),
            'melhorenvio_app_name' => Setting::get('melhorenvio_app_name', Setting::get('store_name', config('app.name'))),
            'melhorenvio_app_email' => Setting::get('melhorenvio_app_email', Setting::get('mail_from_address', 'contato@loja.com.br')),

            // EnviaMais
            'enviamais_api_key' => Setting::get('enviamais_api_key'),
            'enviamais_dev_mode' => Setting::get('enviamais_dev_mode', 'production'),

            // Visual Identity & Store Presentation
            'store_name' => Setting::get('store_name', config('app.name', 'Denner Tênis')),
            'store_company_name' => Setting::get('store_company_name', ''),
            'store_tagline' => Setting::get('store_tagline', 'Móveis de alto padrão para sua casa'),
            'store_logo' => Setting::get('store_logo'),
            'store_logo_size' => Setting::get('store_logo_size', '100'),
            'store_icon' => Setting::get('store_icon', 'chair'),
            'primary_color' => Setting::get('primary_color', '#10b981'),
            'secondary_color' => Setting::get('secondary_color', '#0f172a'),
            'header_bg_color' => Setting::get('header_bg_color', '#ffffff'),
            'header_text_color' => Setting::get('header_text_color', '#0f172a'),
            'footer_bg_color' => Setting::get('footer_bg_color', '#ffffff'),
            'footer_text_color' => Setting::get('footer_text_color', '#0f172a'),
            'auth_login_image' => Setting::get('auth_login_image'),
            'auth_login_title' => Setting::get('auth_login_title', 'Sua próxima missão começa aqui.'),
            'auth_login_subtitle' => Setting::get('auth_login_subtitle', 'Equipamentos de airsoft, pescaria, barracas e vestuário tático.'),
            'auth_login_badge' => Setting::get('auth_login_badge', 'Acesso Exclusivo'),

            // Contact, Social & Customer Service
            'store_phone' => Setting::get('store_phone', ''),
            'store_whatsapp' => Setting::get('store_whatsapp', Setting::get('store_phone', '')),
            'store_whatsapp_message' => Setting::get('store_whatsapp_message', 'Olá! Gostaria de mais informações sobre os produtos.'),
            'store_email' => Setting::get('store_email', Setting::get('mail_from_address', '')),
            'store_opening_hours' => Setting::get('store_opening_hours', 'Segunda a Sexta: 09h às 18h | Sábado: 09h às 13h'),
            'store_instagram' => Setting::get('store_instagram', ''),
            'store_facebook' => Setting::get('store_facebook', ''),
            'store_tiktok' => Setting::get('store_tiktok', ''),
            'store_youtube' => Setting::get('store_youtube', ''),
            'store_footer_description' => Setting::get('store_footer_description', 'Sua loja especializada em tênis de corrida, treino e performance das melhores marcas mundiais, com envio rápido e garantia de originalidade.'),

            // Store Address & Pickup
            'store_street' => Setting::get('store_street'),
            'store_number' => Setting::get('store_number'),
            'store_complement' => Setting::get('store_complement', ''),
            'store_neighborhood' => Setting::get('store_neighborhood'),
            'store_city' => Setting::get('store_city'),
            'store_state' => Setting::get('store_state'),
            'store_zip' => Setting::get('store_zip'),
            'store_document' => Setting::get('store_document', ''),
            'store_state_registration' => Setting::get('store_state_registration', ''),
            'shipping_additional_days' => Setting::get('shipping_additional_days', '0'),
            'shipping_additional_fee' => Setting::get('shipping_additional_fee', '0'),
            'enable_store_pickup' => Setting::get('enable_store_pickup', '1'),
            'store_pickup_name' => Setting::get('store_pickup_name', 'DENNER Tênis - Loja Física'),
            'store_pickup_hours' => Setting::get('store_pickup_hours', 'Segunda a Sexta: 09h às 18h | Sábado: 09h às 13h'),
            'store_pickup_timeframe' => Setting::get('store_pickup_timeframe', 'Pronto em até 2 horas úteis após confirmação do pagamento'),
            'store_pickup_instructions' => Setting::get('store_pickup_instructions', 'Apresente documento oficial com foto e o número do pedido no balcão.'),

            // Email (SMTP)
            'mail_mailer' => Setting::get('mail_mailer', config('mail.default')),
            'mail_host' => Setting::get('mail_host', config('mail.mailers.smtp.host')),
            'mail_port' => Setting::get('mail_port', config('mail.mailers.smtp.port')),
            'mail_username' => Setting::get('mail_username', config('mail.mailers.smtp.username')),
            'mail_password' => Setting::get('mail_password', ''),
            'mail_encryption' => Setting::get('mail_encryption', config('mail.mailers.smtp.encryption')),
            'mail_from_address' => Setting::get('mail_from_address', config('mail.from.address')),
            'mail_from_name' => Setting::get('mail_from_name', config('mail.from.name')),
        ];

        $melhorEnvioBalance = null;
        if (!empty($settings['melhorenvio_token'])) {
            $melhorEnvioBalance = app(MelhorEnvioService::class)->getBalance();
        }

        return view('admin.settings.index', compact('settings', 'melhorEnvioBalance'));
    }

    public function testMelhorEnvio(MelhorEnvioService $melhorEnvio)
    {
        $result = $melhorEnvio->validateToken();

        return response()->json($result, $result['success'] ? 200 : 422);
    }

    public function getMelhorEnvioBalance(Request $request, MelhorEnvioService $melhorEnvio)
    {
        $force = $request->boolean('refresh', false);
        $balance = $melhorEnvio->getBalance($force);

        if (!$balance) {
            return response()->json([
                'success' => false,
                'message' => 'Token do Melhor Envio não configurado ou inacessível no momento.',
            ], 422);
        }

        return response()->json($balance, ($balance['success'] ?? false) ? 200 : 422);
    }

    public function testEnviaMais(EnviaMaisService $enviaMais)
    {
        $isValid = $enviaMais::class; // dummy call to ensure service injection works

        // Re-construct service to use current settings (could be unsaved if in a real app, but here we use saved ones)
        // Actually, the service constructor uses Setting::get, so it's fine.

        $success = $enviaMais->validateToken();

        if ($success) {
            return response()->json([
                'success' => true,
                'message' => 'Conexão com EnviaMais estabelecida com sucesso!'
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Falha ao conectar com EnviaMais. Verifique seu token e o ambiente selecionado.'
        ], 422);
    }

    public function update(Request $request)
    {
        // Payment Gateway
        if ($request->has('payment_gateway')) {
            Setting::set('payment_gateway', $request->payment_gateway);
        }

        if ($request->has('asaas_url')) {
            Setting::set('asaas_url', $request->asaas_url);
        }

        if ($request->has('asaas_api_key')) {
            if ($request->asaas_api_key && !str_contains($request->asaas_api_key, '****')) {
                Setting::set('asaas_api_key', $request->asaas_api_key, true);
            }
        }

        // Webhook token
        if ($request->has('asaas_webhook_token') && $request->asaas_webhook_token && !str_contains($request->asaas_webhook_token, '****')) {
            Setting::set('asaas_webhook_token', $request->asaas_webhook_token, true);
        }

        // Mercado Pago Credentials
        if ($request->has('mercadopago_access_token')) {
            if ($request->mercadopago_access_token && !str_contains($request->mercadopago_access_token, '****')) {
                Setting::set('mercadopago_access_token', trim($request->mercadopago_access_token), true);
            }
        }

        if ($request->has('mercadopago_public_key')) {
            if ($request->mercadopago_public_key && !str_contains($request->mercadopago_public_key, '****')) {
                Setting::set('mercadopago_public_key', trim($request->mercadopago_public_key));
            }
        }

        if ($request->has('mercadopago_webhook_secret')) {
            if ($request->mercadopago_webhook_secret && !str_contains($request->mercadopago_webhook_secret, '****')) {
                Setting::set('mercadopago_webhook_secret', trim($request->mercadopago_webhook_secret), true);
            }
        }

        // Visual Identity & Store Presentation
        Setting::set('store_name', $request->store_name ?? '');
        Setting::set('store_company_name', $request->store_company_name ?? '');
        Setting::set('store_tagline', $request->store_tagline ?? '');
        Setting::set('store_logo_size', $request->store_logo_size ?? '100');
        Setting::set('store_icon', $request->store_icon ?? 'chair');
        Setting::set('primary_color', $request->primary_color ?? '#10b981');
        Setting::set('secondary_color', $request->secondary_color ?? '#0f172a');
        Setting::set('header_bg_color', $request->header_bg_color ?? '#ffffff');
        Setting::set('header_text_color', $request->header_text_color ?? '#0f172a');
        Setting::set('footer_bg_color', $request->footer_bg_color ?? '#ffffff');
        Setting::set('footer_text_color', $request->footer_text_color ?? '#0f172a');

        // Contact, Social & Customer Service
        Setting::set('store_phone', $request->store_phone ?? '');
        Setting::set('store_whatsapp', $request->store_whatsapp ?? '');
        Setting::set('store_whatsapp_message', $request->store_whatsapp_message ?? '');
        Setting::set('store_email', $request->store_email ?? '');
        Setting::set('store_opening_hours', $request->store_opening_hours ?? '');
        Setting::set('store_instagram', $request->store_instagram ?? '');
        Setting::set('store_facebook', $request->store_facebook ?? '');
        Setting::set('store_tiktok', $request->store_tiktok ?? '');
        Setting::set('store_youtube', $request->store_youtube ?? '');
        Setting::set('store_footer_description', $request->store_footer_description ?? '');

        // Store Address & Pickup
        Setting::set('store_street', $request->store_street ?? '');
        Setting::set('store_number', $request->store_number ?? '');
        Setting::set('store_complement', $request->store_complement ?? '');
        Setting::set('store_neighborhood', $request->store_neighborhood ?? '');
        Setting::set('store_city', $request->store_city ?? '');
        Setting::set('store_state', $request->store_state ?? '');
        Setting::set('store_zip', $request->store_zip ?? '');
        Setting::set('store_document', $request->store_document ?? '');
        Setting::set('store_state_registration', $request->store_state_registration ?? '');
        Setting::set('shipping_additional_days', $request->shipping_additional_days ?? '0');
        Setting::set('shipping_additional_fee', $request->shipping_additional_fee ?? '0');
        Setting::set('enable_store_pickup', $request->enable_store_pickup ? '1' : '0');
        Setting::set('store_pickup_name', $request->store_pickup_name ?? '');
        Setting::set('store_pickup_hours', $request->store_pickup_hours ?? '');
        Setting::set('store_pickup_timeframe', $request->store_pickup_timeframe ?? '');
        Setting::set('store_pickup_instructions', $request->store_pickup_instructions ?? '');

        // Shipping Settings (Melhor Envio & EnviaMais)
        if ($request->has('shipping_provider')) {
            Setting::set('shipping_provider', $request->shipping_provider);
        }

        if ($request->has('melhorenvio_token')) {
            if ($request->melhorenvio_token && !str_contains($request->melhorenvio_token, '****')) {
                Setting::set('melhorenvio_token', trim($request->melhorenvio_token), true);
            }
        }
        if ($request->has('melhorenvio_environment')) {
            Setting::set('melhorenvio_environment', $request->melhorenvio_environment);
        }
        if ($request->has('melhorenvio_app_name')) {
            Setting::set('melhorenvio_app_name', $request->melhorenvio_app_name);
        }
        if ($request->has('melhorenvio_app_email')) {
            Setting::set('melhorenvio_app_email', $request->melhorenvio_app_email);
        }

        // EnviaMais Shipping
        if ($request->has('enviamais_api_key') && $request->enviamais_api_key && !str_contains($request->enviamais_api_key, '****')) {
            Setting::set('enviamais_api_key', $request->enviamais_api_key, true);
        }
        Setting::set('enviamais_dev_mode', $request->enviamais_dev_mode ?? 'production');

        // Email (SMTP)
        Setting::set('mail_mailer', $request->mail_mailer ?? 'smtp');
        Setting::set('mail_host', $request->mail_host ?? '');
        Setting::set('mail_port', $request->mail_port ?? '587');
        Setting::set('mail_username', $request->mail_username ?? '');
        if ($request->has('mail_password') && $request->mail_password && !str_contains($request->mail_password, '****')) {
            Setting::set('mail_password', $request->mail_password, true); // encrypt
        }
        Setting::set('mail_encryption', $request->mail_encryption ?? 'tls');
        Setting::set('mail_from_address', $request->mail_from_address ?? '');
        Setting::set('mail_from_name', $request->mail_from_name ?? '');

        // Logo upload and removal
        if ($request->remove_logo === '1') {
            $oldLogo = Setting::get('store_logo');
            if ($oldLogo) {
                Storage::disk('public')->delete($oldLogo);
            }
            Setting::set('store_logo', null);
        } elseif ($request->hasFile('store_logo') && $request->file('store_logo')->isValid()) {
            // Delete old logo
            $oldLogo = Setting::get('store_logo');
            if ($oldLogo) {
                Storage::disk('public')->delete($oldLogo);
            }

            $path = app(ImageOptimizationService::class)->storeOptimized($request->file('store_logo'), 'logos', 800, 800, 88);
            Setting::set('store_logo', $path);
        }

        // Login Screen Presentation & Image
        if ($request->has('auth_login_title')) {
            Setting::set('auth_login_title', $request->auth_login_title);
        }
        if ($request->has('auth_login_subtitle')) {
            Setting::set('auth_login_subtitle', $request->auth_login_subtitle);
        }
        if ($request->has('auth_login_badge')) {
            Setting::set('auth_login_badge', $request->auth_login_badge);
        }

        if ($request->remove_auth_login_image === '1') {
            $oldImage = Setting::get('auth_login_image');
            if ($oldImage && !str_starts_with($oldImage, 'http')) {
                Storage::disk('public')->delete($oldImage);
            }
            Setting::set('auth_login_image', null);
        } elseif ($request->hasFile('auth_login_image') && $request->file('auth_login_image')->isValid()) {
            $oldImage = Setting::get('auth_login_image');
            if ($oldImage && !str_starts_with($oldImage, 'http')) {
                Storage::disk('public')->delete($oldImage);
            }
            $path = app(ImageOptimizationService::class)->storeOptimized($request->file('auth_login_image'), 'auth', 1600, 1600, 82);
            Setting::set('auth_login_image', $path);
        } elseif ($request->filled('auth_login_image_url')) {
            $oldImage = Setting::get('auth_login_image');
            if ($oldImage && !str_starts_with($oldImage, 'http')) {
                Storage::disk('public')->delete($oldImage);
            }
            Setting::set('auth_login_image', trim($request->auth_login_image_url));
        }

        return back()->with('success', 'Configurações atualizadas com sucesso!');
    }
}
