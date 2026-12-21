<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class WhatsAppService
{
    /**
     * Sends a text message. Adjust the request below to match YOUR WhatsApp API:
     * auth header, field names, and how the phone number must be formatted.
     */
    public function send(string $to, string $message): void
    {
        Http::withToken(config('whatsapp.token'))
            ->acceptJson()
            ->timeout(15)
            ->post(config('whatsapp.url'), [
                'to' => $to,           // 2547XXXXXXXX (rename/reformat if your API wants something else)
                'message' => $message,
            ])
            ->throw();
    }
}
