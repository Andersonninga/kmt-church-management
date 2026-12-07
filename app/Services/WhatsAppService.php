<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Sends WhatsApp OTP verification codes via Meta WhatsApp Cloud API.
 */
class WhatsAppService
{
    /** Normalize Tanzanian / international phone numbers to E.164 digits (no '+'). */
    public static function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if (str_starts_with($digits, '0') && strlen($digits) === 10) {
            return '255'.substr($digits, 1);
        }

        return $digits;
    }

    public function isConfigured(): bool
    {
        return ! empty(config('kmt.whatsapp.token'))
            && ! empty(config('kmt.whatsapp.phone_number_id'));
    }

    /**
     * @return array{sent: bool, fallback_code: string|null, error: string|null}
     */
    public function sendOtp(string $phone, string $code): array
    {
        $to = self::normalizePhone($phone);

        if (! $this->isConfigured()) {
            Log::info("WhatsApp OTP (Meta API not configured) for {$to}: {$code}");

            return [
                'sent' => false,
                'fallback_code' => $code,
                'error' => null,
            ];
        }

        $version = config('kmt.whatsapp.api_version', 'v21.0');
        $phoneId = config('kmt.whatsapp.phone_number_id');
        $token = config('kmt.whatsapp.token');
        $template = config('kmt.whatsapp.template_name');

        $payload = $template
            ? [
                'messaging_product' => 'whatsapp',
                'to' => $to,
                'type' => 'template',
                'template' => [
                    'name' => $template,
                    'language' => ['code' => config('kmt.whatsapp.template_lang', 'en_US')],
                    'components' => [
                        [
                            'type' => 'body',
                            'parameters' => [
                                ['type' => 'text', 'text' => $code],
                            ],
                        ],
                        [
                            'type' => 'button',
                            'sub_type' => 'url',
                            'index' => '0',
                            'parameters' => [
                                ['type' => 'text', 'text' => $code],
                            ],
                        ],
                    ],
                ],
            ]
            : [
                'messaging_product' => 'whatsapp',
                'recipient_type' => 'individual',
                'to' => $to,
                'type' => 'text',
                'text' => [
                    'preview_url' => false,
                    'body' => "KMT: Kodi yako ya uthibitisho ni *{$code}*. Itatumika ndani ya dakika 10. Usimpe mtu yeyote.",
                ],
            ];

        try {
            $response = Http::withToken($token)
                ->timeout(15)
                ->post("https://graph.facebook.com/{$version}/{$phoneId}/messages", $payload);

            if ($response->successful()) {
                return ['sent' => true, 'fallback_code' => null, 'error' => null];
            }

            $message = $response->json('error.message') ?? $response->body();
            Log::error("Meta WhatsApp API failed for {$to}: {$message}");

            return ['sent' => false, 'fallback_code' => null, 'error' => $message];
        } catch (\Throwable $e) {
            Log::error("Meta WhatsApp API exception for {$to}: {$e->getMessage()}");

            return ['sent' => false, 'fallback_code' => null, 'error' => $e->getMessage()];
        }
    }
}
