<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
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

        $order = Order::findForCustomer($data['number'], $data['phone'])?->load(Order::FOR_CUSTOMER);

        // The same answer for a wrong number and a wrong phone, so nobody learns which one was right
        abort_unless($order !== null, 404, 'No order found with this number and mobile.');

        return response()->json(['order' => $order->toCustomerArray()]);
    }
}
