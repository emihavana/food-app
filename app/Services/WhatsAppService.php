<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class WhatsAppService
{
    /**
     * Sends a text through your WhatsApp API (sms-api-2g7v).
     * Phone must be international without the leading 0, e.g. 254712345678.
     * Throws on failure so the queued job retries.
     */
    public function send(string $to, string $message): void
    {
        $base = rtrim(config('whatsapp.url'), '/');

        Http::withToken(config('whatsapp.token'))
            ->acceptJson()
            ->timeout(60) // the server spaces sends 2-6 seconds apart, so allow time
            ->post($base . '/api/v2/send-text', [
                'to' => $to,
                'message' => mb_substr($message, 0, 4096),
            ])
            ->throw();
    }
}