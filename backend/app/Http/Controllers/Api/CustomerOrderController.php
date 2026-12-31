<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The signed-in customer's own orders, newest first. Only those placed while signed in:
 * guest and staff orders are linked by mobile number, which nobody has verified.
 */
class CustomerOrderController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $orders = $request->user('customer')->orders()
            ->where('placed_signed_in', true)
            ->with(Order::FOR_CUSTOMER)
            ->orderByDesc('id')
            ->cursorPaginate(10);

        return response()->json([
            'orders' => array_map(fn (Order $order): array => $order->toCustomerArray(), $orders->items()),
            'next_cursor' => $orders->nextCursor()?->encode(),
        ]);
    }
}
