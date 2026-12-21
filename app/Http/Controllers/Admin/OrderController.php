<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Inertia\Inertia;

class OrderController extends Controller
{
    public function index()
    {
        $with = ['items.food', 'user'];

        return Inertia::render('Admin/Orders/Index', [
            // Paid and waiting for pickup, oldest first. Pickup codes are NOT sent to the admin.
            'orders' => Order::with($with)->where('status', Order::PAID)->oldest()->get()
                ->map(fn (Order $o) => $o->summary()),
            'collected' => Order::with($with)->where('status', Order::COLLECTED)->latest('updated_at')->get()
                ->map(fn (Order $o) => $o->summary()),
        ]);
    }

    /** The student shows their code; the admin types it in; the food is handed over. */
    public function verify(Request $request)
    {
        $code = strtoupper(trim($request->validate(['code' => ['required', 'string', 'max:10']])['code']));

        $order = Order::where('pickup_code', $code)->where('status', Order::PAID)->first();

        if (!$order) {
            return back()->withErrors(['code' => 'That code is invalid, or the order was already collected.']);
        }

        $order->update(['status' => Order::COLLECTED]);

        return back()->with('success', "Order #{$order->id} handed over.");
    }

    /** Removes collected orders from the screen (soft delete keeps the sales records). */
    public function clear()
    {
        $count = Order::where('status', Order::COLLECTED)->delete();

        return back()->with('success', "Cleared {$count} collected " . ($count === 1 ? 'order.' : 'orders.'));
    }
}
