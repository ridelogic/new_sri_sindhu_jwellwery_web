<?php

namespace App\Services\Api;

use App\Models\PaymentFeeRate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Razorpay\Api\Api;


class RazorpayService
{
    /**
     * Gross-up a base (gold-purchase) amount so that, after Razorpay deducts
     * its fee and GST on that fee from the total charged, the settlement is
     * still exactly the base amount:
     *
     *   total_charged = base / (1 - fee_rate * (1 + gst_rate))
     *
     * Returns the breakdown rounded to 2 decimals (fee + gst + base always
     * sums to total, by construction).
     *
     * @return array{fee: float, gst: float, total: float}
     */
    public static function calculateGrossUp(float $baseAmount, float $feePercent, float $gstPercent): array
    {
        $feeRate = $feePercent / 100;
        $gstRate = $gstPercent / 100;

        $total = round($baseAmount / (1 - $feeRate * (1 + $gstRate)), 2);
        $fee = round($total * $feeRate, 2);
        $gst = round($fee * $gstRate, 2);

        return [
            'fee' => $fee,
            'gst' => $gst,
            'total' => round($baseAmount + $fee + $gst, 2),
        ];
    }

    /**
     * Simple (non-gross-up) deduction: the customer pays exactly
     * $baseAmount; this computes what Razorpay's fee + GST on that fee will
     * take out of it, so (base - fee - gst) is what the merchant actually
     * nets and — in NET_CREDIT mode — what gold is credited on.
     *
     * @return array{fee: float, gst: float, net: float}
     */
    public static function calculateNetDeduction(float $baseAmount, float $feePercent, float $gstPercent): array
    {
        $fee = round($baseAmount * ($feePercent / 100), 2);
        $gst = round($fee * ($gstPercent / 100), 2);

        return [
            'fee' => $fee,
            'gst' => $gst,
            'net' => round($baseAmount - $fee - $gst, 2),
        ];
    }

    /**
     * Preview totals for every currently active payment method, for a given
     * base amount, under the given global calculation mode. Read-only —
     * never creates an order or touches the DB beyond the SELECT.
     *
     * EXTRA_COLLECTION: customer_pays is grossed-up; gold_credit_value is
     * always the base amount.
     * NET_CREDIT: customer_pays is the plain base amount; gold_credit_value
     * is the base amount minus the estimated fee/GST (the actual deduction
     * is only known for certain once Razorpay reports it at verification
     * time — see RazorpayService::fetchActualFeeAndTax()).
     *
     * @return array<int, array{method: string, fee_percent: float, gst_percent: float, fee: float, gst: float, customer_pays: float, gold_credit_value: float}>
     */
    public static function previewActiveMethods(float $baseAmount, string $mode = 'NET_CREDIT'): array
    {
        return PaymentFeeRate::where('is_active', true)
            ->get()
            ->map(function (PaymentFeeRate $rate) use ($baseAmount, $mode) {
                if ($mode === 'EXTRA_COLLECTION') {
                    $breakdown = self::calculateGrossUp($baseAmount, $rate->fee_percent, $rate->gst_percent);
                    $customerPays = $breakdown['total'];
                    $goldCreditValue = $baseAmount;
                } else {
                    $breakdown = self::calculateNetDeduction($baseAmount, $rate->fee_percent, $rate->gst_percent);
                    $customerPays = $baseAmount;
                    $goldCreditValue = $breakdown['net'];
                }

                return [
                    'method' => $rate->method,
                    'fee_percent' => $rate->fee_percent,
                    'gst_percent' => $rate->gst_percent,
                    'fee' => $breakdown['fee'],
                    'gst' => $breakdown['gst'],
                    'customer_pays' => $customerPays,
                    'gold_credit_value' => $goldCreditValue,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Fetch the actual fee + tax Razorpay charged for a captured payment,
     * straight from the Payments API (amounts in paise, converted to
     * rupees here). Returns null — never throws — if the API call fails,
     * times out, or the fields aren't populated yet, so callers can fall
     * back to an explicitly-flagged estimate instead of guessing silently.
     *
     * @return array{fee: float, tax: float}|null
     */
    public static function fetchActualFeeAndTax(string $paymentId, string $key, string $secret): ?array
    {
        try {
            $response = Http::withBasicAuth($key, $secret)
                ->timeout(5)
                ->get("https://api.razorpay.com/v1/payments/{$paymentId}");

            if (!$response->successful()) {
                return null;
            }

            $data = $response->json();

            if (!isset($data['fee']) || !isset($data['tax']) || $data['fee'] === null) {
                return null;
            }

            return [
                'fee' => round(((int) $data['fee']) / 100, 2),
                'tax' => round(((int) $data['tax']) / 100, 2),
            ];
        } catch (\Throwable $e) {
            Log::warning('Razorpay fee/tax fetch failed', [
                'payment_id' => $paymentId,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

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
