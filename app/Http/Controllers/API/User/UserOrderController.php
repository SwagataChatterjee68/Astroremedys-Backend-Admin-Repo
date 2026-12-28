<?php

namespace App\Http\Controllers\API\User;

use App\Http\Controllers\Controller;
use App\Models\UserModel\User;
use App\Models\UserModel\UserOrder;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;

class UserOrderController extends Controller
{
 public function addUserOrder(Request $req)
    {
        try {
            $auth = resolveUserAndToken($req);
            if (empty($auth['status']) || empty($auth['user'])) {
                return response()->json(['error' => $auth['message'] ?? 'Unauthorized', 'status' => 401], 401);
            }
            $user = $auth['user'];
            $token = $auth['token'] ?? null;
            $id = $user->id;

            \Illuminate\Support\Facades\Log::info('addUserOrder request for userId ' . $id . ':', $req->all());

            // Resolve order address from multiple possible keys
            $explicitAddressId = $req->selectedAddressId 
                ?? $req->addressId 
                ?? $req->address_id 
                ?? $req->order_address_id;

            if (is_array($explicitAddressId) && isset($explicitAddressId['id'])) {
                $explicitAddressId = $explicitAddressId['id'];
            }

            if (!empty($explicitAddressId)) {
                $req->merge(['orderAddressId' => $explicitAddressId]);
            } elseif (is_array($req->orderAddressId) && isset($req->orderAddressId['id'])) {
                $req->merge(['orderAddressId' => $req->orderAddressId['id']]);
            }

            // If still empty or not found, fallback to user's latest order address
            if (empty($req->orderAddressId)) {
                $latestAddr = DB::table('order_addresses')
                    ->where('userId', $id)
                    ->orderBy('id', 'DESC')
                    ->first();
                if ($latestAddr) {
                    $req->merge(['orderAddressId' => $latestAddr->id]);
                }
            }

            $data = $req->only(
                'productCategoryId',
                'productId',
                'orderAddressId',
                'payableAmount',
                'gstPercent',
                'paymentMethod',
                'totalPayable',
                'delivery_charge',
                'deliveryCharge',
                'contactNo',
                'phoneNumber'
            );

            $validator = Validator::make($data, [
                'productId' => 'required',
                'orderAddressId' => 'required',
                'payableAmount' => 'required',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'error' => $validator->messages(),
                    'status' => 400,
                ], 400);
            }

            // Someone else's address would show their name, phone and home address in this customer's order
            if (!DB::table('order_addresses')->where('id', $req->orderAddressId)->where('userId', $id)->exists()) {
                return response()->json(['message' => 'Please select one of your saved addresses.', 'status' => 400], 400);
            }

            // $user_country=User::where('id',$id)->where('country','India')->first();
            $user_country=User::where('id',$id)->where('countryCode','+91')->first();
            $inr_usd_conv_rate = DB::table('systemflag')->where('name','UsdtoInr')->select('value')->first();

            $productRecord = DB::table('astromall_products')->where('id', $req->productId)
                ->where('isActive', 1)->where('isDelete', 0)->first();
            if (!$productRecord) {
                return response()->json(['message' => 'This product is not available now.', 'status' => 400], 400);
            }
            $deliveryCharge = (float) ($productRecord->delivery_charge ?? 0);
            $req->merge([
                'productCategoryId' => $productRecord->productCategoryId ?? $req->productCategoryId,
                // Below zero it would act as a discount
                'gstPercent' => $req->gstPercent === null ? null : max(0, (float) $req->gstPercent),
            ]);

            $promoResult = null;
            $originalSubtotal = null;
            $promoDiscount = 0.0;
            if (\App\Services\PromoCodeService::isEnabled() && $req->filled('promo_code')) {
                $qty = max(1, (int) ($req->quantity ?? 1));
                $promoSvc = app(\App\Services\PromoCodeService::class);
                $promoResult = $promoSvc->reserve((string) $req->promo_code, 'astro_shop', (int) $id, [
                    'product_id' => $req->productId,
                    'quantity' => $qty,
                ]);
                if (!$promoResult['ok']) {
                    return response()->json(['message' => $promoResult['message'], 'status' => 400], 400);
                }
                $originalSubtotal = (float) $promoResult['original_amount'];
                $promoDiscount = (float) $promoResult['discount_amount'];
                $discountedSubtotal = (float) $promoResult['final_amount'];
                // Convert delivery charge once here; PromoCodeService already resolved subtotal in INR.
                $deliveryCharge = $user_country ? floatval($deliveryCharge) : floatval(convertusdtoinr($deliveryCharge));
                $gstPercent = floatval($req->gstPercent ?? 0);
                $gstAmount = round($discountedSubtotal * ($gstPercent / 100), 2);
                $req->merge([
                    'payableAmount' => $discountedSubtotal,
                    'totalPayable' => round($discountedSubtotal + $deliveryCharge + $gstAmount, 2),
                ]);
            }

            $contactNo = $req->contactNo ?? $req->phoneNumber ?? $req->contact_no ?? $req->phone;
            if (empty($contactNo)) {
                $addr = DB::table('order_addresses')->where('id', $req->orderAddressId)->first();
                $contactNo = $addr->phoneNumber ?? $user->contactNo ?? null;
            }

            $price = null;
            if (!$promoResult) {
                // Same currency rule as the prices the customer sees (Product::getAmountAttribute)
                $inRupees = $user_country || viewerUsesRupees($user->countryCode);
                $price = $this->priceShopOrder($productRecord, $inRupees, $req);
                if (!$price) {
                    return response()->json([
                        'message' => 'The price or delivery charge of this product has changed. Please open the product again and place the order.',
                        'status' => 400,
                    ], 400);
                }
                $toInr = fn ($amount) => round((float) ($inRupees ? $amount : convertusdtoinr($amount)), 2);
                $deliveryCharge = $toInr($deliveryCharge);
                $req->merge([
                    'payableAmount' => $toInr($price['subtotal']),
                    'totalPayable' => $toInr($price['total']),
                ]);
            }

            $pro_reccommend=DB::table('product_recommends')->where('userId',$id)->where('productId',$req->productId)->where('recommDateTime', '>=', Carbon::now()->subDay())->latest()->first();

            $chargeToCheck = (float) ($req->totalPayable > 0 ? $req->totalPayable : $req->payableAmount);
            $txResult = DB::transaction(function () use ($req, $id, $contactNo, $pro_reccommend, $deliveryCharge, $inr_usd_conv_rate, $promoResult, $originalSubtotal, $promoDiscount, $chargeToCheck, $price) {
                $wallet = DB::table('user_wallets')
                    ->where('userId', '=', $id)
                    ->lockForUpdate()
                    ->first();

                if (!$wallet || (float) $wallet->amount < $chargeToCheck) {
                    return ['insufficient' => true];
                }

                $order = new UserOrder([
                    'userId' => $id,
                    'contactNo' => $contactNo,
                    'productCategoryId' => $req->productCategoryId,
                    'productId' => $req->productId,
                    'orderAddressId' => $req->orderAddressId,
                    'pro_recommend_id'=> $pro_reccommend ? $pro_reccommend->id : null,
                    'payableAmount' => $req->payableAmount,
                    'delivery_charge' => $deliveryCharge,
                    'orderType' => 'astromall',
                    'gstPercent' => $req->gstPercent,
                    'totalPayable' => $req->totalPayable,
                    'paymentMethod' => $req->paymentMethod ?? $req->payamentMethod ?? 'wallet',
                    'orderStatus' => 'Pending',
                    'inr_usd_conversion_rate'=>$inr_usd_conv_rate->value,
                ]);
                $order->created_at = now();
                $order->updated_at = now();
                $quantity = $price['quantity'] ?? (int) $req->quantity;
                if ($quantity > 0 && \Illuminate\Support\Facades\Schema::hasColumn('order_request', 'quantity')) {
                    $order->quantity = $quantity;
                }
                if (!empty($promoResult['usage'])) {
                    $order->couponCode = $promoResult['code'] ?? null;
                    if (\Illuminate\Support\Facades\Schema::hasColumn('order_request', 'promo_code_id')) {
                        $order->promo_code_id = $promoResult['promo']?->id;
                        $order->promo_code = $promoResult['code'] ?? null;
                        $order->original_amount = $originalSubtotal;
                        $order->discount_amount = $promoDiscount;
                    }
                }
                $order->save();

                $debitRes = \App\Services\WalletBalanceService::debitCashbackFirst(
                    (int) $id,
                    (float) $req->totalPayable,
                    'astro_shop',
                    (int) $order->id,
                    'Astro Shop order #' . $order->id,
                    'astro_shop_debit:' . $order->id
                );
                if (empty($debitRes['ok'])) {
                    throw new \RuntimeException('Insufficient wallet balance.');
                }

                $transaction = array(
                    'userId' => $id,
                    'amount' => $req->totalPayable,
                    'isCredit' => false,
                    "transactionType" => 'astromallOrder',
                    'created_at' => Carbon::now(),
                    'updated_at' => Carbon::now(),
                    'inr_usd_conversion_rate'=>$inr_usd_conv_rate->value,
                );
                DB::table('wallettransaction')->insert($transaction);

                if (!empty($promoResult['usage'])) {
                    app(\App\Services\PromoCodeService::class)->confirmUsage((int) $promoResult['usage']->id, [
                        'order_id' => $order->id,
                    ]);
                }

                return ['insufficient' => false, 'order' => $order];
            });

            if (!empty($txResult['insufficient'])) {
                if (!empty($promoResult['usage'])) {
                    app(\App\Services\PromoCodeService::class)->releaseUsage((int) $promoResult['usage']->id);
                }
                return response()->json([
                    'message' => 'Insufficient Balance in Your Wallet !',
                    'status' => 400,
                ], 400);
            }

            $order = $txResult['order'];
            return response()->json([
                'message' => 'User Order add sucessfully',
                'recordList' => $order,
                'status' => 200,
            ], 200);
        } catch (\Exception$e) {
            if (!empty($promoResult['usage'])) {
                app(\App\Services\PromoCodeService::class)->releaseUsage((int) $promoResult['usage']->id);
            }
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }

    }

    /**
     * Price of a wallet order, from the product itself. The amounts in the request are only compared with it,
     * so nobody can pay less, and nobody is charged a different total than the one they saw.
     * Installed apps do not send the quantity, so it is worked out from the total they send.
     * Returns null when the sent total does not fit this product.
     */
    private function priceShopOrder(object $product, bool $inRupees, Request $req): ?array
    {
        $unit = (float) ($inRupees ? $product->amount : (($product->usd_amount ?? null) ?: $product->amount));
        if ($unit <= 0) {
            return null;
        }
        $delivery = (float) ($product->delivery_charge ?? 0);
        $gst = (float) ($req->gstPercent ?? 0) / 100;
        $price = fn (int $qty) => [
            'quantity' => $qty,
            'subtotal' => round($unit * $qty, 2),
            'total' => round($unit * $qty * (1 + $gst) + $delivery, 2),
        ];

        $asked = $req->filled('quantity') ? (int) $req->quantity : null;
        if ($asked !== null && ($asked < 1 || $asked > 50)) {
            return null;
        }
        // Coin wallets show coins, which cannot be compared with a price in money
        if (strtolower((string) systemflag('walletType')) === 'coin') {
            return $price($asked ?? 1);
        }

        $hasTotal = (float) $req->totalPayable > 0;
        $sent = (float) ($hasTotal ? $req->totalPayable : $req->payableAmount);
        foreach ($asked !== null ? [$asked] : range(1, 50) as $qty) {
            $expected = $price($qty);
            // The app drops the decimals of the price and the delivery charge
            $rounded = floor($unit) * $qty * (1 + $gst) + ($hasTotal ? floor($delivery) : 0);
            if (abs($sent - $expected[$hasTotal ? 'total' : 'subtotal']) < 0.02 || abs($sent - $rounded) < 0.02) {
                return $expected;
            }
        }

        return null;
    }

    /** A customer cancels their own order before it is packed. The money goes back to the wallet once. */
    public function cancelOrder(Request $req)
    {
        try {
            $auth = resolveUserAndToken($req);
            if (empty($auth['status']) || empty($auth['user'])) {
                return response()->json(['error' => 'Unauthorized', 'message' => $auth['message'] ?? 'Unauthorized', 'status' => 401], 401);
            }
            $id = (int) $auth['user']->id;

            return DB::transaction(function () use ($req, $id) {
                $order = DB::table('order_request')
                    ->where('id', (int) $req->orderId)
                    ->where('userId', $id)
                    ->where('orderType', 'astromall')
                    ->lockForUpdate()
                    ->first();
                if (!$order) {
                    return response()->json(['message' => 'Order not found.', 'status' => 404], 404);
                }
                if (!in_array($order->orderStatus, ['Pending', 'Confirmed'], true)) {
                    return response()->json([
                        'message' => $order->orderStatus === 'Cancelled'
                            ? 'This order is already cancelled.'
                            : 'This order can not be cancelled now because it is ' . strtolower((string) $order->orderStatus) . '.',
                        'status' => 400,
                    ], 400);
                }

                DB::table('order_request')->where('id', $order->id)->update(['orderStatus' => 'Cancelled', 'updated_at' => Carbon::now()]);

                $refund = (float) str_replace(',', '', (string) $order->totalPayable);
                if ($refund > 0) {
                    // Same reference as the refund in the admin panel, so an order is never refunded twice
                    $credit = \App\Services\WalletBalanceService::credit(
                        $id,
                        $refund,
                        'customer',
                        'refund',
                        'astro_shop',
                        (int) $order->id,
                        'Astro Shop order #' . $order->id . ' cancelled refund',
                        'astro_shop_refund:' . $order->id
                    );
                    if (empty($credit['ok'])) {
                        throw new \RuntimeException('Order could not be cancelled. Please try again.');
                    }
                    if (empty($credit['duplicate'])) {
                        DB::table('wallettransaction')->insert([
                            'userId' => $id,
                            'amount' => $refund,
                            'isCredit' => true,
                            'transactionType' => 'astromallOrder',
                            'created_at' => Carbon::now(),
                            'updated_at' => Carbon::now(),
                            'inr_usd_conversion_rate' => DB::table('systemflag')->where('name', 'UsdtoInr')->value('value') ?? 1,
                        ]);
                    }
                }

                return response()->json([
                    'message' => 'User Order Cancel sucessfully',
                    'recordList' => [['totalPayable' => $order->totalPayable]],
                    'status' => 200,
                ], 200);
            });
        } catch (\Exception $e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    /**
     * POST /api/astro-shop/razorpay/create-order
     * Creates a Razorpay order for direct Astro Shop product checkout without touching wallets.
     */
    public function createRazorpayOrder(Request $req)
    {
        $user = $req->attributes->get('authenticated_user') ?? Auth::guard('api')->user();
        if (!$user || (int) ($user->isDelete ?? 0) !== 0 || $user->deleted_at !== null) {
            return response()->json(['status' => false, 'message' => 'Unauthorized'], 401);
        }

        $productId = $req->input('product_id') ?? $req->input('productId');
        $addressId = $req->input('order_address_id')
            ?? $req->input('orderAddressId')
            ?? $req->input('address_id')
            ?? $req->input('addressId')
            ?? $req->input('selectedAddressId');
        if (is_array($addressId) && isset($addressId['id'])) {
            $addressId = $addressId['id'];
        }

        $validator = Validator::make([
            'product_id' => $productId,
            'order_address_id' => $addressId,
            'quantity' => $req->input('quantity', 1),
        ], [
            'product_id' => 'required|integer|min:1',
            'order_address_id' => 'required|integer|min:1',
            'quantity' => 'required|integer|min:1|max:50',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        $quantity = (int) $req->input('quantity', 1);

        $productQuery = DB::table('astromall_products')->where('id', (int) $productId);
        if (Schema::hasColumn('astromall_products', 'isActive')) {
            $productQuery->where('isActive', 1);
        }
        if (Schema::hasColumn('astromall_products', 'isDelete')) {
            $productQuery->where('isDelete', 0);
        }
        $product = $productQuery->first();
        if (!$product) {
            return response()->json(['status' => false, 'message' => 'Product not found or unavailable.'], 404);
        }

        if (Schema::hasColumn('astromall_products', 'stock') && $product->stock !== null && (int) $product->stock < $quantity) {
            return response()->json(['status' => false, 'message' => 'Requested product quantity is out of stock.'], 422);
        }

        $address = DB::table('order_addresses')
            ->where('id', (int) $addressId)
            ->where('userId', (int) $user->id)
            ->first();
        if (!$address) {
            return response()->json(['status' => false, 'message' => 'Delivery address not found.'], 404);
        }

        $creds = $this->resolveRazorpayCredentials();
        if (empty($creds['key_id']) || empty($creds['key_secret'])) {
            return response()->json(['status' => false, 'message' => 'Razorpay credentials are not configured.'], 500);
        }

        $serviceAmount = round((float) $product->amount * $quantity, 2);
        $deliveryCharge = round((float) ($product->delivery_charge ?? 0), 2);
        $isTaxInclusive = property_exists($product, 'is_tax_inclusive')
            ? (bool) $product->is_tax_inclusive
            : (property_exists($product, 'tax_inclusive') ? (bool) $product->tax_inclusive : true);
        $gstPercent = $isTaxInclusive
            ? 0.0
            : (float) (DB::table('systemflag')->where('name', 'Gst')->value('value') ?? 0);

        $discountAmount = 0.0;
        $promoMeta = [];
        if (\App\Services\PromoCodeService::isEnabled() && $req->filled('promo_code')) {
            $promoSvc = app(\App\Services\PromoCodeService::class);
            $promoRes = $promoSvc->reserve((string) $req->input('promo_code'), 'astro_shop', (int) $user->id, [
                'product_id' => (int) $product->id,
                'quantity' => $quantity,
            ]);
            if (empty($promoRes['ok'])) {
                return response()->json(['status' => false, 'message' => $promoRes['message'] ?? 'Invalid promo code.'], 422);
            }
            $discountAmount = round((float) ($promoRes['discount_amount'] ?? 0), 2);
            $promoMeta = [
                'promo_usage_id' => $promoRes['usage_id'] ?? null,
                'promo_code_id' => $promoRes['promo']?->id ?? null,
                'promo_code' => $promoRes['code'] ?? null,
                'original_amount' => $serviceAmount,
                'discount_amount' => $discountAmount,
            ];
        }

        $netSubtotal = max(0.0, round($serviceAmount - $discountAmount, 2));
        $gstAmount = round($netSubtotal * ($gstPercent / 100), 2);
        $payableAmount = round($netSubtotal + $deliveryCharge + $gstAmount, 2);

        if ($payableAmount < 1.0) {
            if (!empty($promoMeta['promo_usage_id'])) {
                app(\App\Services\PromoCodeService::class)->releaseUsage((int) $promoMeta['promo_usage_id']);
            }
            return response()->json(['status' => false, 'message' => 'Payable amount must be at least ₹1.00 for Razorpay checkout.'], 422);
        }

        $idempotencyKey = $req->filled('idempotency_key') ? trim((string) $req->input('idempotency_key')) : null;
        if ($idempotencyKey !== null && $idempotencyKey !== '') {
            $existingPending = DB::table('payment')
                ->where('userId', (int) $user->id)
                ->where('paymentStatus', 'pending')
                ->orderByDesc('id')
                ->get()
                ->first(function ($row) use ($idempotencyKey, $product, $quantity, $address, $payableAmount) {
                    $info = json_decode((string) $row->payment_order_info, true);
                    $isAstroShop = ($row->payment_for === 'astro_shop')
                        || (is_array($info) && (($info['checkout_type'] ?? null) === 'astro_shop' || (!empty($info['product_id']) && !empty($info['order_address_id']))));
                    return $isAstroShop
                        && is_array($info)
                        && ($info['idempotency_key'] ?? null) === $idempotencyKey
                        && (int) ($info['product_id'] ?? 0) === (int) $product->id
                        && (int) ($info['quantity'] ?? 0) === $quantity
                        && (int) ($info['order_address_id'] ?? 0) === (int) $address->id
                        && abs((float) $row->amount - $payableAmount) < 0.01;
                });

            if ($existingPending) {
                return response()->json([
                    'status' => true,
                    'message' => 'Razorpay order retrieved successfully.',
                    'data' => [
                        'razorpay_order_id' => (string) $existingPending->paymentReference,
                        'razorpay_key_id' => $creds['key_id'],
                        'amount' => $payableAmount,
                        'amount_paise' => (int) round($payableAmount * 100),
                        'currency' => 'INR',
                        'product_id' => (int) $product->id,
                        'quantity' => $quantity,
                        'order_address_id' => (int) $address->id,
                        'service_amount' => $serviceAmount,
                        'delivery_charge' => $deliveryCharge,
                        'gst_percent' => $gstPercent,
                        'gst_amount' => $gstAmount,
                        'discount_amount' => $discountAmount,
                        'payable_amount' => $payableAmount,
                        'is_tax_inclusive' => $isTaxInclusive,
                    ],
                ], 200);
            }
        }

        try {
            $amountPaise = (int) round($payableAmount * 100);
            $api = $this->makeRazorpayApi($creds['key_id'], $creds['key_secret']);
            $rzpOrder = $api->order->create([
                'amount' => $amountPaise,
                'currency' => 'INR',
                'receipt' => 'astro_shop_' . $user->id . '_' . time(),
            ]);
            $rzpOrderId = is_array($rzpOrder) ? ($rzpOrder['id'] ?? null) : ($rzpOrder->id ?? null);
            if (!$rzpOrderId) {
                throw new \RuntimeException('Failed to obtain Razorpay order ID.');
            }

            $usdtoInr = (string) (DB::table('systemflag')->where('name', 'UsdtoInr')->value('value') ?? '80');
            $orderInfo = array_merge([
                'checkout_type' => 'astro_shop',
                'product_id' => (int) $product->id,
                'product_category_id' => $product->productCategoryId ?? null,
                'quantity' => $quantity,
                'order_address_id' => (int) $address->id,
                'contact_no' => $address->phoneNumber ?? $user->contactNo ?? null,
                'service_amount' => $serviceAmount,
                'delivery_charge' => $deliveryCharge,
                'gst_percent' => $gstPercent,
                'gst_amount' => $gstAmount,
                'discount_amount' => $discountAmount,
                'payable_amount' => $payableAmount,
                'is_tax_inclusive' => $isTaxInclusive,
                'idempotency_key' => $idempotencyKey,
            ], $promoMeta);

            DB::table('payment')->insert([
                'paymentMode' => 'RazorPay',
                'payment_for' => 'astro_shop',
                'paymentReference' => (string) $rzpOrderId,
                'inr_usd_conversion_rate' => $usdtoInr,
                'amount' => $payableAmount,
                'userId' => (int) $user->id,
                'paymentStatus' => 'pending',
                'signature' => null,
                'orderId' => null,
                'cashback_amount' => 0,
                'payment_order_info' => json_encode($orderInfo),
                'created_at' => now(),
                'updated_at' => now(),
                'createdBy' => (int) $user->id,
                'modifiedBy' => (int) $user->id,
            ]);

            return response()->json([
                'status' => true,
                'message' => 'Razorpay order created successfully.',
                'data' => [
                    'razorpay_order_id' => (string) $rzpOrderId,
                    'razorpay_key_id' => $creds['key_id'],
                    'amount' => $payableAmount,
                    'amount_paise' => $amountPaise,
                    'currency' => 'INR',
                    'product_id' => (int) $product->id,
                    'quantity' => $quantity,
                    'order_address_id' => (int) $address->id,
                    'service_amount' => $serviceAmount,
                    'delivery_charge' => $deliveryCharge,
                    'gst_percent' => $gstPercent,
                    'gst_amount' => $gstAmount,
                    'discount_amount' => $discountAmount,
                    'payable_amount' => $payableAmount,
                    'is_tax_inclusive' => $isTaxInclusive,
                ],
            ], 200);
        } catch (\Exception $e) {
            if (!empty($promoMeta['promo_usage_id'])) {
                app(\App\Services\PromoCodeService::class)->releaseUsage((int) $promoMeta['promo_usage_id']);
            }
            return response()->json(['status' => false, 'message' => 'Unable to initiate Razorpay payment.'], 500);
        }
    }

    /**
     * POST /api/astro-shop/razorpay/verify-payment
     * Verifies Razorpay signature + captured payment + amount/currency and creates the confirmed Astro Shop order.
     */
    public function verifyRazorpayPayment(Request $req)
    {
        $user = $req->attributes->get('authenticated_user') ?? Auth::guard('api')->user();
        if (!$user || (int) ($user->isDelete ?? 0) !== 0 || $user->deleted_at !== null) {
            return response()->json(['status' => false, 'message' => 'Unauthorized'], 401);
        }

        $validator = Validator::make($req->all(), [
            'razorpay_order_id' => 'required|string',
            'razorpay_payment_id' => 'required|string',
            'razorpay_signature' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        $razorpayOrderId = (string) $req->input('razorpay_order_id');
        $razorpayPaymentId = (string) $req->input('razorpay_payment_id');
        $razorpaySignature = (string) $req->input('razorpay_signature');

        $creds = $this->resolveRazorpayCredentials();
        if (empty($creds['key_id']) || empty($creds['key_secret'])) {
            return response()->json(['status' => false, 'message' => 'Razorpay credentials are not configured.'], 500);
        }

        return DB::transaction(function () use ($user, $razorpayOrderId, $razorpayPaymentId, $razorpaySignature, $creds) {
            $payment = DB::table('payment')
                ->where('paymentReference', $razorpayOrderId)
                ->where('userId', (int) $user->id)
                ->lockForUpdate()
                ->first();

            $info = $payment ? (json_decode((string) $payment->payment_order_info, true) ?: []) : [];
            $isAstroShopPayment = $payment && (
                $payment->payment_for === 'astro_shop'
                || ($info['checkout_type'] ?? null) === 'astro_shop'
                || (!empty($info['product_id']) && !empty($info['order_address_id']))
            );

            if (!$isAstroShopPayment) {
                return response()->json(['status' => false, 'message' => 'Payment order not found.'], 404);
            }

            if ($payment->paymentStatus === 'success' && !empty($payment->orderId)) {
                $existingOrder = UserOrder::find((int) $payment->orderId);
                return response()->json([
                    'status' => true,
                    'duplicate' => true,
                    'message' => 'Payment already verified.',
                    'order' => $existingOrder,
                ], 200);
            }

            try {
                $api = $this->makeRazorpayApi($creds['key_id'], $creds['key_secret']);
                $api->utility->verifyPaymentSignature([
                    'razorpay_order_id' => $razorpayOrderId,
                    'razorpay_payment_id' => $razorpayPaymentId,
                    'razorpay_signature' => $razorpaySignature,
                ]);

                $rzpPayment = $api->payment->fetch($razorpayPaymentId);
                $rzpStatus = strtolower((string) (is_array($rzpPayment) ? ($rzpPayment['status'] ?? '') : ($rzpPayment->status ?? '')));
                $rzpOrderRef = (string) (is_array($rzpPayment) ? ($rzpPayment['order_id'] ?? '') : ($rzpPayment->order_id ?? ''));
                $rzpCurrency = strtoupper((string) (is_array($rzpPayment) ? ($rzpPayment['currency'] ?? '') : ($rzpPayment->currency ?? '')));
                $rzpAmountPaise = (int) (is_array($rzpPayment) ? ($rzpPayment['amount'] ?? 0) : ($rzpPayment->amount ?? 0));

                if ($rzpStatus !== 'captured') {
                    return response()->json(['status' => false, 'message' => 'Payment is not captured.'], 400);
                }
                if ($rzpOrderRef !== $razorpayOrderId) {
                    return response()->json(['status' => false, 'message' => 'Payment order mismatch.'], 400);
                }
                if ($rzpCurrency !== 'INR') {
                    return response()->json(['status' => false, 'message' => 'Invalid payment currency.'], 400);
                }
                $expectedPaise = (int) round((float) $payment->amount * 100);
                if ($rzpAmountPaise !== $expectedPaise) {
                    return response()->json(['status' => false, 'message' => 'Payment amount mismatch.'], 400);
                }
            } catch (\Exception $e) {
                DB::table('payment')->where('id', $payment->id)->update([
                    'paymentStatus' => 'failed',
                    'updated_at' => now(),
                    'modifiedBy' => (int) $user->id,
                ]);
                if (!empty($info['promo_usage_id'])) {
                    app(\App\Services\PromoCodeService::class)->releaseUsage((int) $info['promo_usage_id']);
                }
                return response()->json(['status' => false, 'message' => 'Razorpay payment verification failed.'], 400);
            }

            $proRecommend = Schema::hasTable('product_recommends')
                ? DB::table('product_recommends')
                    ->where('userId', (int) $user->id)
                    ->where('productId', (int) ($info['product_id'] ?? 0))
                    ->where('recommDateTime', '>=', Carbon::now()->subDay())
                    ->latest()
                    ->first()
                : null;

            $netSubtotal = max(0.0, round((float) ($info['service_amount'] ?? $payment->amount) - (float) ($info['discount_amount'] ?? 0), 2));

            $order = new UserOrder([
                'userId' => (int) $user->id,
                'contactNo' => $info['contact_no'] ?? $user->contactNo,
                'productCategoryId' => $info['product_category_id'] ?? null,
                'productId' => (int) ($info['product_id'] ?? 0),
                'orderAddressId' => (int) ($info['order_address_id'] ?? 0),
                'pro_recommend_id' => $proRecommend ? $proRecommend->id : null,
                'payableAmount' => $netSubtotal,
                'delivery_charge' => (float) ($info['delivery_charge'] ?? 0),
                'walletBalanceDeducted' => 0,
                'orderType' => 'astromall',
                'gstPercent' => (float) ($info['gst_percent'] ?? 0),
                'totalPayable' => (float) $payment->amount,
                'paymentMethod' => 'razorpay',
                'orderStatus' => 'Pending',
                'inr_usd_conversion_rate' => $payment->inr_usd_conversion_rate,
            ]);
            $order->created_at = now();
            $order->updated_at = now();
            if (!empty($info['promo_usage_id'])) {
                $order->couponCode = $info['promo_code'] ?? null;
                if (Schema::hasColumn('order_request', 'promo_code_id')) {
                    $order->promo_code_id = $info['promo_code_id'] ?? null;
                    $order->promo_code = $info['promo_code'] ?? null;
                    $order->original_amount = $info['original_amount'] ?? null;
                    $order->discount_amount = $info['discount_amount'] ?? 0;
                }
            }
            $order->save();

            if (!empty($info['promo_usage_id'])) {
                app(\App\Services\PromoCodeService::class)->confirmUsage((int) $info['promo_usage_id'], [
                    'order_id' => (int) $order->id,
                ]);
            }

            $info['razorpay_payment_id'] = $razorpayPaymentId;
            DB::table('payment')->where('id', $payment->id)->update([
                'paymentStatus' => 'success',
                'signature' => $razorpaySignature,
                'orderId' => (int) $order->id,
                'payment_order_info' => json_encode($info),
                'updated_at' => now(),
                'modifiedBy' => (int) $user->id,
            ]);

            return response()->json([
                'status' => true,
                'duplicate' => false,
                'message' => 'Astro Shop order confirmed successfully.',
                'order' => $order,
            ], 200);
        });
    }

    protected function resolveRazorpayCredentials(): array
    {
        $paymentModeFlag = DB::table('systemflag')->where('name', 'PaymentMode')->value('value');
        if (strtolower((string) $paymentModeFlag) === 'sandbox' || strtolower((string) $paymentModeFlag) === 'test') {
            $keyId = DB::table('systemflag')->where('name', 'razorpayTestingkeyId')->value('value');
            $keySecret = DB::table('systemflag')->where('name', 'razorpayTestingSecretkey')->value('value');
        } else {
            $keyId = DB::table('systemflag')->where('name', 'razorpayLivekeyId')->value('value');
            $keySecret = DB::table('systemflag')->where('name', 'razorpayLiveSecretkey')->value('value');
            if (!$keyId || !$keySecret) {
                $keyId = DB::table('systemflag')->where('name', 'razorpayTestingkeyId')->value('value');
                $keySecret = DB::table('systemflag')->where('name', 'razorpayTestingSecretkey')->value('value');
            }
        }

        return [
            'key_id' => $keyId ? (string) $keyId : '',
            'key_secret' => $keySecret ? (string) $keySecret : '',
        ];
    }

    protected function makeRazorpayApi(string $keyId, string $keySecret)
    {
        if (app()->bound('astro_shop.razorpay_api')) {
            return app('astro_shop.razorpay_api');
        }
        return new \Razorpay\Api\Api($keyId, $keySecret);
    }
}
