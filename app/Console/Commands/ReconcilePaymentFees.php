<?php

namespace App\Console\Commands;

use App\Models\PaymentFeeRate;
use App\Models\SchemePayment;
use App\Models\UserWallet;
use App\Models\WalletTransaction;
use App\Models\SiteInfo;
use App\Services\Api\RazorpayService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * NET_CREDIT payments verified before Razorpay had reported the actual
 * fee/tax for that payment are credited on an explicitly-flagged estimate
 * (reconciliation_status = 'pending'). This command re-checks each one
 * against Razorpay's Payments API and, once the real fee/tax is available,
 * corrects the credited gold grams by the (usually small) difference
 * between the estimate and the actual deduction.
 *
 * Safe to run repeatedly — a payment already 'confirmed' is never touched
 * again, and a payment still not reported by Razorpay is left 'pending'
 * for the next run. Not scheduled automatically; run manually or wire into
 * your own scheduler once you're satisfied with its behavior.
 */
class ReconcilePaymentFees extends Command
{
    protected $signature = 'payments:reconcile-fees {--dry-run : Report what would change without writing anything}';

    protected $description = 'Reconcile NET_CREDIT payments still marked as a fee estimate against Razorpay\'s actual reported fee/tax';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $gateway = \App\Models\PaymentGateway::where('is_default', 1)->where('status', 1)->first();
        if (!$gateway) {
            $this->error('No default payment gateway configured.');
            return self::FAILURE;
        }
        $key = $gateway->payment_method === 'T' ? $gateway->test_key : $gateway->live_key;
        $secret = $gateway->payment_method === 'T' ? $gateway->test_secret : $gateway->live_secret;

        $pending = SchemePayment::where('reconciliation_status', 'pending')
            ->where('fee_is_estimated', true)
            ->whereNotNull('razorpay_payment_id')
            ->get();

        if ($pending->isEmpty()) {
            $this->info('No pending fee reconciliations.');
            return self::SUCCESS;
        }

        $this->info("Found {$pending->count()} pending reconciliation(s).");
        $confirmed = 0;
        $stillPending = 0;

        foreach ($pending as $payment) {
            $fetched = RazorpayService::fetchActualFeeAndTax($payment->razorpay_payment_id, $key, $secret);

            if ($fetched === null) {
                $stillPending++;
                $this->line("  [pending] payment #{$payment->id} ({$payment->razorpay_payment_id}) — actual fee/tax not yet available from Razorpay.");
                continue;
            }

            $actualFee = $fetched['fee'];
            $actualGst = $fetched['tax'];
            $newCreditedAmount = round((float) $payment->amount - $actualFee - $actualGst, 2);
            if ($newCreditedAmount < 0) {
                $newCreditedAmount = 0;
            }

            $siteInfo = SiteInfo::latest()->first();
            $pricePerGram = $siteInfo?->effectiveGoldSellingPrice();
            if (!$pricePerGram || $pricePerGram <= 0) {
                $this->error("  [skip] payment #{$payment->id} — gold rate unavailable, cannot recompute grams.");
                continue;
            }

            $newGrams = round($newCreditedAmount / $pricePerGram, 6);
            $gramsDelta = round($newGrams - (float) $payment->credited_grams, 6);

            $this->line(
                "  [confirmed] payment #{$payment->id}: estimated fee {$payment->gateway_fee} -> actual {$actualFee}, "
                . "estimated gst {$payment->gateway_gst} -> actual {$actualGst}, grams delta {$gramsDelta}"
            );

            if ($dryRun) {
                $confirmed++;
                continue;
            }

            DB::transaction(function () use ($payment, $actualFee, $actualGst, $newCreditedAmount, $newGrams, $gramsDelta) {
                $payment->refresh();
                // Someone else may have already confirmed this row.
                if ($payment->reconciliation_status !== 'pending') {
                    return;
                }

                $payment->update([
                    'gateway_fee' => $actualFee,
                    'gateway_gst' => $actualGst,
                    'credited_amount' => $newCreditedAmount,
                    'credited_grams' => $newGrams,
                    'reconciliation_status' => 'confirmed',
                    'fee_is_estimated' => false,
                ]);

                if (abs($gramsDelta) > 0) {
                    $wallet = UserWallet::firstOrCreate(
                        ['user_id' => $payment->user_id],
                        ['gold_balance' => 0]
                    );
                    $wallet->increment('gold_balance', $gramsDelta);

                    WalletTransaction::create([
                        'user_id' => $payment->user_id,
                        'scheme_payment_id' => $payment->id,
                        'metal_type' => 'gold',
                        'grams' => abs($gramsDelta),
                        'type' => $gramsDelta >= 0 ? 'credit' : 'debit',
                        'remarks' => 'Gateway fee reconciliation adjustment',
                    ]);
                }
            });

            $confirmed++;
        }

        $this->info(($dryRun ? '[dry-run] ' : '') . "Done. Confirmed: {$confirmed}. Still pending: {$stillPending}.");
        return self::SUCCESS;
    }
}
