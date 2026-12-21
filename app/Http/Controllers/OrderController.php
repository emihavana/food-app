<?php

namespace App\Http\Controllers;

use App\Models\Food;
use App\Models\Order;
use App\Services\MpesaService;
use App\Support\Phone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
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

  public function show(Request $request, Order $order, MpesaService $mpesa)
{
    abort_unless($order->user_id === $request->user()->id, 403);

    if ($order->status === Order::PENDING) {
        // Give the prompt a few seconds, then ask Safaricom directly (at most once every 10 seconds per order).
        if ($order->created_at->lt(now()->subSeconds(15)) && Cache::add("mpesa-query-{$order->id}", true, 10)) {
            try {
                $result = $mpesa->queryStatus($order);
            } catch (Throwable $e) {
                report($e);
                $result = null;
            }

            if ($result === 'paid') {
                $order->markPaid();
            } elseif ($result === 'failed') {
                $order->update(['status' => Order::FAILED]);
            }
        }

        // Last resort: no answer after 3 minutes means the prompt was not completed.
        if ($order->status === Order::PENDING && $order->created_at->lt(now()->subMinutes(3))) {
            $order->update(['status' => Order::FAILED]);
        }
    }

    $order->refresh()->load('items.food');

    return Inertia::render('Orders/Show', ['order' => $order->summary(withCode: true)]);
}

    /** Student pays again for a failed order (optionally with a different M-Pesa number). */
    public function retry(Request $request, Order $order, MpesaService $mpesa)
    {
        abort_unless($order->user_id === $request->user()->id, 403);
        abort_unless($order->status === Order::FAILED, 422);

        $request->merge(['phone' => Phone::normalize($request->input('phone', $order->phone))]);
        $data = $request->validate(
            ['phone' => ['required', 'regex:/^254[17]\d{8}$/']],
            ['phone.regex' => 'Enter a valid Safaricom number, e.g. 0712345678.'],
        );

        $order->load('items.food');

        $unavailable = $order->items
            ->filter(fn ($i) => !$i->food || $i->food->trashed() || !$i->food->is_available)
            ->map(fn ($i) => $i->food?->name ?? 'An item')
            ->unique();

        if ($unavailable->isNotEmpty()) {
            return back()->with('error', $unavailable->implode(', ')
                . ' is not available right now, so this order cannot be paid. Please place a new order.');
        }

        // Use today's prices in case the admin changed them since the first attempt.
        $total = 0;
        foreach ($order->items as $item) {
            $item->update(['price' => $item->food->price]);
            $total += $item->food->price * $item->quantity;
        }

        $order->update([
            'phone' => $data['phone'],
            'total' => $total,
            'status' => Order::PENDING,
            'checkout_request_id' => null,
            'mpesa_receipt' => null,
        ]);

        try {
            $order->update(['checkout_request_id' => $mpesa->stkPush($order)]);
        } catch (Throwable $e) {
            report($e);
            $order->update(['status' => Order::FAILED]);

            return back()->with('error', 'We could not start the M-Pesa payment. Please try again.');
        }

        return to_route('orders.show', $order);
    }

    /** Student cancels a payment that is still waiting for the M-Pesa PIN. */
public function cancel(Request $request, Order $order)
{
    abort_unless($order->user_id === $request->user()->id, 403);

    if ($order->status === Order::PENDING) {
        $order->update(['status' => Order::FAILED]);
    }

    return back()->with('success', 'Payment cancelled. You can try again.');
}
    /** Remove one failed order from the student's list. */
    public function destroy(Request $request, Order $order)
    {
        abort_unless($order->user_id === $request->user()->id, 403);
        abort_unless($order->status === Order::FAILED, 422);

        $order->delete();

        return to_route('orders.index')->with('success', 'Order removed.');
    }

    /** Remove all of the student's failed orders. */
    public function clearFailed(Request $request)
    {
        $request->user()->orders()->where('status', Order::FAILED)->delete();

        return back()->with('success', 'Failed orders cleared.');
    }
}