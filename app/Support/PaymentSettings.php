<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

class PaymentSettings
{
    private const SETTING_KEY = 'payments';

    /**
     * @return array{
     *     currency: string,
     *     cod: array{enabled: bool, title: string, description: string},
     *     razorpay: array{enabled: bool, title: string, description: string, key_id: string, key_secret: string, webhook_secret: string, sandbox: bool}
     * }
     */
    public static function get(): array
    {
        $stored = Setting::getValue(self::SETTING_KEY, []) ?? [];
        $cod = is_array($stored['cod'] ?? null) ? $stored['cod'] : [];
        $razorpay = is_array($stored['razorpay'] ?? null) ? $stored['razorpay'] : [];

        $envKeyId = (string) (config('services.razorpay.key_id') ?? '');
        $envKeySecret = (string) (config('services.razorpay.key_secret') ?? '');
        $envWebhookSecret = (string) (config('services.razorpay.webhook_secret') ?? '');

        return [
            'currency' => strtoupper((string) ($stored['currency'] ?? 'INR')),
            'cod' => [
                'enabled' => (bool) ($cod['enabled'] ?? true),
                'title' => (string) ($cod['title'] ?? 'Cash on Delivery'),
                'description' => (string) ($cod['description'] ?? 'Pay cash directly to the driver on pickup or completion.'),
            ],
            'razorpay' => [
                'enabled' => (bool) ($razorpay['enabled'] ?? ($envKeyId !== '' && $envKeySecret !== '')),
                'title' => (string) ($razorpay['title'] ?? 'Razorpay'),
                'description' => (string) ($razorpay['description'] ?? 'Pay securely via UPI, cards, net banking, or wallets.'),
                'key_id' => trim((string) ($razorpay['key_id'] ?? '')) ?: $envKeyId,
                'key_secret' => self::decrypt($razorpay['key_secret'] ?? null) ?: $envKeySecret,
                'webhook_secret' => self::decrypt($razorpay['webhook_secret'] ?? null) ?: $envWebhookSecret,
                'sandbox' => (bool) ($razorpay['sandbox'] ?? true),
            ],
        ];
    }

    /**
     * Safe representation for the admin settings API (never exposes raw secrets).
     *
     * @return array<string, mixed>
     */
    public static function toAdminArray(): array
    {
        $settings = self::get();

        return [
            'currency' => $settings['currency'],
            'cod' => $settings['cod'],
            'razorpay' => [
                'enabled' => $settings['razorpay']['enabled'],
                'title' => $settings['razorpay']['title'],
                'description' => $settings['razorpay']['description'],
                'key_id' => $settings['razorpay']['key_id'],
                'has_key_secret' => $settings['razorpay']['key_secret'] !== '',
                'has_webhook_secret' => $settings['razorpay']['webhook_secret'] !== '',
                'sandbox' => $settings['razorpay']['sandbox'],
                'webhook_url' => route('api.public.webhooks.razorpay'),
            ],
        ];
    }

    /**
     * Safe representation of enabled gateways for the public checkout page.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function enabledGateways(): array
    {
        $settings = self::get();
        $gateways = [];

        if ($settings['cod']['enabled']) {
            $gateways[] = [
                'id' => 'cod',
                'title' => $settings['cod']['title'],
                'description' => $settings['cod']['description'],
            ];
        }

        if (self::isRazorpayReady($settings)) {
            $gateways[] = [
                'id' => 'razorpay',
                'title' => $settings['razorpay']['title'],
                'description' => $settings['razorpay']['description'],
                'key_id' => $settings['razorpay']['key_id'],
                'sandbox' => $settings['razorpay']['sandbox'],
            ];
        }

        return $gateways;
    }

    public static function isMethodEnabled(string $method): bool
    {
        $settings = self::get();

        return match ($method) {
            'cod' => $settings['cod']['enabled'],
            'razorpay' => self::isRazorpayReady($settings),
            default => false,
        };
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public static function save(array $input): void
    {
        $existing = Setting::getValue(self::SETTING_KEY, []) ?? [];
        $existingRazorpay = is_array($existing['razorpay'] ?? null) ? $existing['razorpay'] : [];
        $razorpayInput = is_array($input['razorpay'] ?? null) ? $input['razorpay'] : [];

        $keySecret = $razorpayInput['key_secret'] ?? null;
        $webhookSecret = $razorpayInput['webhook_secret'] ?? null;

        Setting::putValue(self::SETTING_KEY, [
            'currency' => strtoupper((string) ($input['currency'] ?? $existing['currency'] ?? 'INR')),
            'cod' => [
                'enabled' => (bool) ($input['cod']['enabled'] ?? false),
                'title' => trim((string) ($input['cod']['title'] ?? 'Cash on Delivery')),
                'description' => trim((string) ($input['cod']['description'] ?? '')),
            ],
            'razorpay' => [
                'enabled' => (bool) ($razorpayInput['enabled'] ?? false),
                'title' => trim((string) ($razorpayInput['title'] ?? 'Razorpay')),
                'description' => trim((string) ($razorpayInput['description'] ?? '')),
                'key_id' => trim((string) ($razorpayInput['key_id'] ?? '')),
                'key_secret' => is_string($keySecret) && trim($keySecret) !== ''
                    ? Crypt::encryptString(trim($keySecret))
                    : ($existingRazorpay['key_secret'] ?? null),
                'webhook_secret' => is_string($webhookSecret) && trim($webhookSecret) !== ''
                    ? Crypt::encryptString(trim($webhookSecret))
                    : ($existingRazorpay['webhook_secret'] ?? null),
                'sandbox' => (bool) ($razorpayInput['sandbox'] ?? true),
            ],
        ]);
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    private static function isRazorpayReady(array $settings): bool
    {
        return (bool) $settings['razorpay']['enabled']
            && $settings['razorpay']['key_id'] !== ''
            && $settings['razorpay']['key_secret'] !== '';
    }

    private static function decrypt(mixed $value): string
    {
        if (! is_string($value) || $value === '') {
            return '';
        }

        try {
            return Crypt::decryptString($value);
        } catch (DecryptException) {
            return '';
        }
    }
}
