<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Where a customer's order is now. Order numbers run in sequence and can be guessed, so the
 * mobile number must match too, and the answer never holds a name, address or phone.
 */
class OrderTrackingController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $data = $request->validate([
            'number' => ['required', 'string', 'max:30'],
            'phone' => ['required', 'string', 'max:30'],
        ]);

        $order = Order::findForCustomer($data['number'], $data['phone'])?->load('items');

        // The same answer for a wrong number and a wrong phone, so nobody learns which one was right
        abort_unless($order !== null, 404, 'No order found with this number and mobile.');

        return response()->json(['order' => [
            'number' => $order->number,
            'status' => $order->status->value,
            'placed_at' => $order->created_at?->toIso8601String(),
            'confirmed_at' => $order->confirmed_at?->toIso8601String(),
            'delivered_at' => $order->delivered_at?->toIso8601String(),
            'items' => $order->items->map(fn (OrderItem $item): array => [
                'name' => $item->product_name,
                'option' => $item->variant_name,
                'quantity' => $item->quantity,
                'total' => $item->lineTotal(),
            ]),
            'subtotal' => $order->subtotal,
            'delivery_charge' => $order->delivery_charge,
            'discount' => $order->discount,
            'total' => $order->total,
            'advance' => $order->advance,
            'to_collect' => $order->toCollect(),
        ]]);
    }
}
