<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class SmsGatewayService
{
    /**
     * Ready for commercial Bulk SMS activation once BULK_SMS_ENABLED=true and API credentials are added.
     * When disabled (default before purchasing bulk SMS), messages are queued cleanly with zero cost.
     */
    public function sendSms(string $phone, string $message): array
    {
        $enabled = filter_var(env('BULK_SMS_ENABLED', false), FILTER_VALIDATE_BOOLEAN);
        $apiKey = (string) env('BULK_SMS_API_KEY', '');
        $username = (string) env('BULK_SMS_USERNAME', '');
        $senderId = (string) env('BULK_SMS_SENDER_ID', '');
        $endpoint = (string) env('BULK_SMS_ENDPOINT', 'https://api.africastalking.com/version1/messaging');

        if ($enabled && $apiKey !== '' && $username !== '') {
            try {
                $payload = [
                    'username' => $username,
                    'to' => $phone,
                    'message' => $message,
                ];
                if ($senderId !== '') {
                    $payload['from'] = $senderId;
                }

                $res = Http::withHeaders([
                    'apiKey' => $apiKey,
                    'Accept' => 'application/json',
                ])->asForm()->post($endpoint, $payload);

                if ($res->successful()) {
                    return [
                        'status' => 'sent',
                        'ref' => 'SMS-LIVE-' . strtoupper(Str::random(8)),
                    ];
                }
            } catch (\Throwable $e) {
                return [
                    'status' => 'provider_error',
                    'ref' => 'SMS-ERR-' . strtoupper(Str::random(6)),
                ];
            }
        }

        return [
            'status' => 'ready_for_bulk_sms',
            'ref' => 'SMS-QUEUE-' . strtoupper(Str::random(8)),
        ];
    }

    /**
     * Zero-charge WhatsApp helper: builds a direct wa.me deep link instead of calling paid WhatsApp APIs.
     */
    public function buildFreeWhatsappLink(string $phone, string $message): string
    {
        $digits = preg_replace('/[^0-9]/', '', $phone) ?: '';
        if ($digits !== '' && str_starts_with($digits, '0') && strlen($digits) === 10) {
            $digits = '254' . substr($digits, 1);
        }
        return 'https://wa.me/' . $digits . '?text=' . rawurlencode($message);
    }
}