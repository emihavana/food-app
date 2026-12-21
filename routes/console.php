<?php

use App\Models\Order;
use Illuminate\Support\Facades\Schedule;

// Students who ignore the M-Pesa prompt: mark the order failed after 3 minutes so they can retry.
// Run locally with: php artisan schedule:work
Schedule::call(function () {
    Order::where('status', Order::PENDING)
        ->where('updated_at', '<', now()->subMinutes(3))
        ->update(['status' => Order::FAILED]);
})->everyMinute()->name('expire-pending-orders');