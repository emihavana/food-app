<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Order extends Model
{
    use SoftDeletes;

    public const PENDING = 'pending';     // STK push sent, waiting for the student to pay
    public const PAID = 'paid';           // paid, pickup code issued, waiting at the counter
    public const COLLECTED = 'collected'; // admin confirmed the code and handed over the food
    public const FAILED = 'failed';       // payment cancelled, failed or timed out

    protected $fillable = [
        'user_id', 'phone', 'total', 'status',
        'pickup_code', 'checkout_request_id', 'mpesa_receipt',
    ];

    protected $casts = ['total' => 'integer'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /** 5 characters, no look-alikes (0/O, 1/I) so it is easy to read out loud. */
    public static function newPickupCode(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

        do {
            $code = '';
            for ($i = 0; $i < 5; $i++) {
                $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
        } while (static::withTrashed()->where('pickup_code', $code)->exists());

        return $code;
    }

    /** Shape sent to the Vue pages. The code is only sent to the student who owns the order. */
    public function summary(bool $withCode = false): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status,
            'total' => $this->total,
            'phone' => $this->phone,
            'student' => $this->user?->name,
            'pickup_code' => $withCode ? $this->pickup_code : null,
            'created_at' => $this->created_at->toIso8601String(),
            'items' => $this->items->map(fn ($i) => [
                'id' => $i->id,
                'quantity' => $i->quantity,
                'price' => $i->price,
                'name' => $i->food?->name ?? 'Removed item',
            ])->values(),
        ];
    }
    /** Marks the order paid, issues the pickup code and queues the WhatsApp message. */
public function markPaid(?string $receipt = null): void
{
    $this->update([
        'status' => self::PAID,
        'mpesa_receipt' => $receipt,
        'pickup_code' => self::newPickupCode(),
    ]);

    $this->load('items.food');
    $lines = $this->items->map(fn ($i) => "{$i->quantity} x " . ($i->food?->name ?? 'Item'))->implode(', ');

    \App\Jobs\SendWhatsAppMessage::dispatch($this->phone,
        "✅ Order #{$this->id} confirmed\n" .
        "{$lines}\n" .
        "Paid KES {$this->total}" . ($receipt ? " (M-Pesa ref {$receipt})" : '') . "\n\n" .
        "Your pickup code: *{$this->pickup_code}*\n" .
        "Show this code at the counter to collect your food."
    );
}
}