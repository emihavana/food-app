<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class MpesaService
{
    private function base(): string
    {
        return config('mpesa.env') === 'production'
            ? 'https://api.safaricom.co.ke'
            : 'https://sandbox.safaricom.co.ke';
    }

    private function token(): string
    {
        return Cache::remember('mpesa_token_' . config('mpesa.env'), 3000, function () {
            $res = Http::withBasicAuth(config('mpesa.key'), config('mpesa.secret'))
                ->timeout(20)
                ->get($this->base() . '/oauth/v1/generate?grant_type=client_credentials');

            $token = $res->json('access_token');
            if (!$token) {
                throw new RuntimeException('Could not get M-Pesa access token: ' . $res->body());
            }
            return $token;
        });
    }

    /** Sends the payment prompt to the student's phone. Returns the CheckoutRequestID. */
    public function stkPush(Order $order): string
    {
        $shortcode = config('mpesa.shortcode');
        $timestamp = now()->format('YmdHis');

        $res = Http::withToken($this->token())->timeout(30)->post($this->base() . '/mpesa/stkpush/v1/processrequest', [
            'BusinessShortCode' => $shortcode,
            'Password' => base64_encode($shortcode . config('mpesa.passkey') . $timestamp),
            'Timestamp' => $timestamp,
            'TransactionType' => config('mpesa.transaction_type'),
            'Amount' => $order->total,
            'PartyA' => $order->phone,
            'PartyB' => config('mpesa.till') ?: $shortcode,
            'PhoneNumber' => $order->phone,
            'CallBackURL' => config('mpesa.callback_url'),
            'AccountReference' => 'ORDER' . $order->id,
            'TransactionDesc' => 'Food order ' . $order->id,
        ]);

        if ($res->json('ResponseCode') !== '0' || !$res->json('CheckoutRequestID')) {
            throw new RuntimeException('STK push rejected: ' . $res->body());
        }

        return $res->json('CheckoutRequestID');
    }
    /** Asks Safaricom whether a payment went through. Returns 'paid', 'failed', or null (still waiting). */
public function queryStatus(Order $order): ?string
{
    if (!$order->checkout_request_id) {
        return null;
    }

    $shortcode = config('mpesa.shortcode');
    $timestamp = now()->format('YmdHis');

    $res = Http::withToken($this->token())->timeout(30)->post($this->base() . '/mpesa/stkpushquery/v1/query', [
        'BusinessShortCode' => $shortcode,
        'Password' => base64_encode($shortcode . config('mpesa.passkey') . $timestamp),
        'Timestamp' => $timestamp,
        'CheckoutRequestID' => $order->checkout_request_id,
    ]);

    // Still being processed (errorCode 500.001.1001), or the response is unclear: try again later.
    if ($res->json('errorCode') || $res->json('ResultCode') === null) {
        return null;
    }

    return (string) $res->json('ResultCode') === '0' ? 'paid' : 'failed';
}
}