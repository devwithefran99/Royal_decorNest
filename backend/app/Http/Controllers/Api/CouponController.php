<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\CheckoutException;
use App\Http\Controllers\Controller;
use App\Models\Coupon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Looks up a code for the checkout page, which then shows the discount as the cart changes.
 * Placing the order checks everything again, and only there who already used it.
 */
class CouponController extends Controller
{
    public function check(Request $request): JsonResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:50']]);

        $coupon = Coupon::where('code', Coupon::cleanCode($data['code']))->first()
            ?? throw CheckoutException::coupon('invalid');
        $coupon->assertUsable();

        return response()->json(['coupon' => $coupon->only(['code', 'type', 'value', 'min_subtotal'])]);
    }
}
