<?php

namespace App\Services\Channels;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Generic HTTP SMS gateway driver. Configure via SMS_GATEWAY_URL / SMS_GATEWAY_API_KEY / SMS_FROM.
 * The gateway receives POST JSON: {to, from, message} with Bearer token auth and returns {id|message_id|sid}.
 */
class SmsChannel implements ChannelInterface
{
    public function name(): string
    {
        return 'sms';
    }

    public function enabled(): bool
    {
        return (bool) config('services.sms.base_url')
            && (bool) config('services.sms.api_key')
            && (bool) config('services.sms.from');
    }

    public function send(string $recipientId, string $text): ?string
    {
        if (! $this->enabled()) {
            return null;
        }

        try {
            $response = Http::timeout(15)
                ->withToken((string) config('services.sms.api_key'))
                ->post((string) config('services.sms.base_url'), [
                    'to' => $recipientId,
                    'from' => (string) config('services.sms.from'),
                    'message' => mb_substr($text, 0, 1600),
                ]);

            if (! $response->successful()) {
                Log::warning('SMS send failed.', ['status' => $response->status()]);

                return null;
            }

            $id = $response->json('id') ?? $response->json('message_id') ?? $response->json('sid');

            return $id !== null ? (string) $id : 'sent';
        } catch (\Throwable $e) {
            Log::warning('SMS send failed.', ['error' => $e->getMessage()]);

            return null;
        }
    }

    public function validSecret(?string $provided): bool
    {
        $secret = (string) config('services.sms.webhook_secret');

        if ($secret === '' || $provided === null) {
            return false;
        }

        return hash_equals($secret, $provided);
    }

    /**
     * @return array<int, array{from: string, name: string, body: string, message_id: string}>
     */
    public function parseWebhook(array $payload): array
    {
        $from = $payload['from'] ?? $payload['from_number'] ?? $payload['msisdn'] ?? null;
        $body = $payload['text'] ?? $payload['body'] ?? $payload['message'] ?? null;

        if ($from === null || $body === null || trim((string) $body) === '') {
            return [];
        }

        return [[
            'from' => (string) $from,
            'name' => (string) ($payload['name'] ?? $from),
            'body' => (string) $body,
            'message_id' => (string) ($payload['message_id'] ?? $payload['id'] ?? ''),
        ]];
    }
}
