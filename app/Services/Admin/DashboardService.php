<?php

namespace App\Services\Admin;

use App\Models\SiteInfo;
use App\Models\User;
use App\Models\Addscheme;
use App\Models\Exchangeapproval;
use App\Models\UserScheme;
use App\Models\SchemePayment;
use App\Models\WalletTransaction;

class DashboardService
{
    public function getSiteInfo()
    {
        return SiteInfo::first();
    }

    public function updateSiteInfo($data)
    {
        // Keep each rate's own "last updated" timestamp in step whenever its
        // value is part of the save — independent of the shared updated_at
        // column (which the mobile API's existing updated_date field reads).
        if (array_key_exists('gold_rate', $data)) {
            $data['gold_rate_updated_at'] = now();
        }
        if (array_key_exists('gold_rate_22k', $data)) {
            $data['gold_rate_22k_updated_at'] = now();
        }
        if (array_key_exists('gold_rate_24k', $data)) {
            $data['gold_rate_24k_updated_at'] = now();
        }
        if (array_key_exists('silver_rate', $data)) {
            $data['silver_rate_updated_at'] = now();
        }

        // gold_rate/silver_rate are legacy NOT NULL columns on this table.
        // On a fresh install with no row yet, one rate may be saved before
        // the other ever is, so give the missing one a safe default instead
        // of failing; an existing row's values are left untouched.
        if (!SiteInfo::where('id', 1)->exists()) {
            $data += ['gold_rate' => 0, 'silver_rate' => 0];
        }

        return SiteInfo::updateOrCreate(
            ['id' => 1], // single-row logic
            $data
        );
    }

    public function getDashboardCounts()
    {
        return [
            'users_count' => User::count(),
            'schemes_count' => Addscheme::count(),
            'active_schemes_count' => Addscheme::where('plan_status', 'Active')->count(),
            // scheme_type is stored as 'Exchange' (confirmed via SHOW COLUMNS /
            // real data); matching the exact case keeps this correct under a
            // case-sensitive collation too, not just MySQL's default ci one.
            'pending_exchange_count' => Exchangeapproval::whereHas('scheme', function ($query) {
                $query->where('scheme_type', 'Exchange');
            })->where('exchange_status', 0)->count(),
            'approved_exchange_count' => Exchangeapproval::whereHas('scheme', function ($query) {
                $query->where('scheme_type', 'Exchange');
            })->where('exchange_status', 1)->count(),
            'rejected_exchange_count' => Exchangeapproval::whereHas('scheme', function ($query) {
                $query->where('scheme_type', 'Exchange');
            })->where('exchange_status', 2)->count(),
            'active_enrollments_count' => UserScheme::where('status', 0)->count(),
            'total_payments_amount' => SchemePayment::where('payment_status', 1)->sum('amount'),
            'pending_cash_verification_count' => SchemePayment::where('payment_type', 'cash')
                ->where('verified_status', 0)
                ->count(),
            'gold_credited_grams' => WalletTransaction::where('metal_type', 'gold')
                ->where('type', 'credit')
                ->sum('grams'),
            // Cash is credited immediately on entry, so payment_status is
            // always 1 for it — this is simply every recorded cash payment,
            // never a bank/available balance figure.
            'total_cash_collections' => SchemePayment::where('payment_type', 'cash')
                ->where('payment_status', 1)
                ->sum('amount'),
            // Still awaiting Admin/Super Admin verification against the
            // shop's actual UPI/bank account — not yet credited.
            'pending_upi_payments_count' => SchemePayment::where('payment_type', 'upi')
                ->where('payment_status', 0)
                ->count(),
            'verified_upi_collections' => SchemePayment::where('payment_type', 'upi')
                ->where('payment_status', 1)
                ->sum('amount'),
        ];
    }
}
