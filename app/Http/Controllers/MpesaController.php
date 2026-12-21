<?php

namespace App\Http\Controllers;

use App\Jobs\SendWhatsAppMessage;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MpesaController extends Controller
{
    /** Safaricom calls this after the student accepts, cancels or ignores the prompt. */
    public function callback(Request $request, string $token)
    {
        // Safaricom does not sign callbacks, so the URL itself carries a secret.
        abort_unless(hash_equals((string) config('mpesa.callback_token'), $token), 404);

        $ack = ['ResultCode' => 0, 'ResultDesc' => 'Accepted'];
        $cb = $request->input('Body.stkCallback', []);

        if (empty($cb['CheckoutRequestID'])) {
            return response()->json($ack);
        }

        $paidOrder = DB::transaction(function () use ($cb) {
            $order = Order::withTrashed()
                ->where('checkout_request_id', $cb['CheckoutRequestID'])
                ->lockForUpdate()
                ->first();

            // Unknown order, or already paid/collected (Safaricom can send a callback twice).
            if (!$order || in_array($order->status, [Order::PAID, Order::COLLECTED], true)) {
                return null;
            }

            if ((int) ($cb['ResultCode'] ?? 1) === 0) {
                // Money was received. This also covers a LATE payment on an order we had
                // already marked failed (or that the student removed): the order comes back to life.
                $items = collect($cb['CallbackMetadata']['Item'] ?? []);

                if ($order->trashed()) {
                    $order->restore();
                }

                $order->update([
                    'status' => Order::PAID,
                    'mpesa_receipt' => $items->firstWhere('Name', 'MpesaReceiptNumber')['Value'] ?? null,
                    'pickup_code' => Order::newPickupCode(),
                ]);

                return $order;
            }

            if ($order->status === Order::PENDING) {
                $order->update(['status' => Order::FAILED]);
            }

            return null;
        });

        if ($paidOrder) {
            $paidOrder->load('items.food');
            $lines = $paidOrder->items->map(fn ($i) => "{$i->quantity} x " . ($i->food?->name ?? 'Item'))->implode(', ');

            SendWhatsAppMessage::dispatch($paidOrder->phone,
                "✅ Order #{$paidOrder->id} confirmed\n" .
                "{$lines}\n" .
                "Paid KES {$paidOrder->total} (M-Pesa ref {$paidOrder->mpesa_receipt})\n\n" .
                "Your pickup code: *{$paidOrder->pickup_code}*\n" .
                "Show this code at the counter to collect your food."
            );
        }

        return response()->json($ack);
    }
}