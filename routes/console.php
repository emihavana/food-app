<?php

use App\Models\Order;
use Illuminate\Support\Facades\Schedule;

// Students who ignore the M-Pesa prompt: mark their order failed after 10 minutes.
// Run locally with: php artisan schedule:work
Schedule::call(function () {
    Order::where('status', Order::PENDING)
        ->where('created_at', '<', now()->subMinutes(10))
        ->update(['status' => Order::FAILED]);
})->everyMinute()->name('expire-pending-orders');
