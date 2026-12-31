<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ProductVariant;
use App\Services\OrderService;
use App\Support\Phone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Cash on Delivery orders from the website, with or without an account. */
class CheckoutController extends Controller
{
    public function store(Request $request, OrderService $orders): JsonResponse
    {
        $data = $request->validate([
            'checkout_key' => ['required', 'uuid'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.variant_id' => ['required', 'integer', 'distinct'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:'.ProductVariant::MAX_ONLINE],
            'expected_total' => ['required', 'integer'],
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'phone' => ['required', 'string', 'max:30'],
            'district' => ['required', 'string', 'max:50'],
            'area' => ['required', 'string', 'min:2', 'max:100'],
            'address' => ['required', 'string', 'min:6', 'max:500'],
            'zone' => ['required', Rule::in(array_keys(OrderService::DELIVERY))],
            'note' => ['nullable', 'string', 'max:500'],
            'coupon_code' => ['nullable', 'string', 'max:50'],
        ]);

        $data['phone'] = Phone::normalize($data['phone'])
            ?? throw ValidationException::withMessages(['phone' => ['Enter a valid mobile number, like 01712345678.']]);

        if (mb_strlen(OrderService::fullAddress($data)) > OrderService::ADDRESS_MAX) {
            throw ValidationException::withMessages(['address' => ['The address is too long.']]);
        }

        $order = $orders->createFromWebsite($data, $request->user('customer'));

        return response()->json(['order' => ['number' => $order->number, 'total' => $order->total]], 201);
    }
}
