<?php

namespace App\Http\Controllers;

use App\Models\Food;
use App\Models\Order;
use App\Services\MpesaService;
use App\Support\Phone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Throwable;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $orders = $request->user()->orders()
            ->with('items.food')
            ->latest()
            ->get()
            ->map(fn (Order $o) => $o->summary(withCode: true));

        return Inertia::render('Orders/Index', ['orders' => $orders]);
    }

    public function store(Request $request, MpesaService $mpesa)
    {
        $request->merge(['phone' => Phone::normalize($request->input('phone'))]);

        $data = $request->validate([
            'phone' => ['required', 'regex:/^254[17]\d{8}$/'],
            'items' => ['required', 'array', 'min:1', 'max:20'],
            'items.*.food_id' => ['required', 'integer', 'distinct'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:20'],
        ], [
            'phone.regex' => 'Enter a valid Safaricom number, e.g. 0712345678.',
        ]);

        $order = DB::transaction(function () use ($data, $request) {
            $foods = Food::whereIn('id', collect($data['items'])->pluck('food_id'))->get()->keyBy('id');

            // Price and availability always come from the database, never from the browser.
            $unavailable = [];
            foreach ($data['items'] as $line) {
                $food = $foods->get($line['food_id']);
                if (!$food || !$food->is_available) {
                    $unavailable[] = $food?->name ?? 'An item';
                }
            }
            if ($unavailable) {
                throw ValidationException::withMessages([
                    'items' => implode(', ', $unavailable) . ' is not available right now. Remove it and try again.',
                ]);
            }

            $order = Order::create([
                'user_id' => $request->user()->id,
                'phone' => $data['phone'],
                'total' => collect($data['items'])->sum(fn ($l) => $foods[$l['food_id']]->price * $l['quantity']),
            ]);

            foreach ($data['items'] as $line) {
                $order->items()->create([
                    'food_id' => $line['food_id'],
                    'quantity' => $line['quantity'],
                    'price' => $foods[$line['food_id']]->price,
                ]);
            }

            return $order;
        });

        try {
            $order->update(['checkout_request_id' => $mpesa->stkPush($order)]);
        } catch (Throwable $e) {
            report($e);
            $order->update(['status' => Order::FAILED]);

            return to_route('orders.show', $order)
                ->with('error', 'We could not start the M-Pesa payment. Please try again.');
        }

        return to_route('orders.show', $order);
    }

    public function show(Request $request, Order $order)
    {
        abort_unless($order->user_id === $request->user()->id, 403);

        $order->load('items.food');

        return Inertia::render('Orders/Show', ['order' => $order->summary(withCode: true)]);
    }
}
