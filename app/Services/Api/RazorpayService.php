<?php

namespace App\Services\Api;

use Razorpay\Api\Api;


class RazorpayService
{
    public static function createOrder($gateway, $amount)
    {
        $key = $gateway->payment_method === 'T'
            ? $gateway->test_key
            : $gateway->live_key;

        $secret = $gateway->payment_method === 'T'
            ? $gateway->test_secret
            : $gateway->live_secret;

        $api = new Api($key, $secret);

        $order = $api->order->create([
            'receipt'  => 'order_' . time(),
            'amount'   => $amount * 100,
            'currency' => 'INR'
        ]);

        return $order;
    }
}
