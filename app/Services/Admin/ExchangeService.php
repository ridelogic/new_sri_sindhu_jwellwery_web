<?php

namespace App\Services\Admin;
use Illuminate\Http\Request;

class ExchangeService
{
    public function calculate($data)
    {
        $exchangeValue =
            $data['net_gold_weight'] *
            $data['todays_gold_rate'] *
            ($data['purity_percentage'] / 100);

        $deduction =
            ($exchangeValue * $data['melting_deduction_percent']) / 100;

        $afterDeduction = $exchangeValue - $deduction;

        $final =
            $afterDeduction -
            ($data['making_charges'] ?? 0) -
            ($data['gst_amount'] ?? 0) -
            ($data['stone_charges'] ?? 0);

        return [
            'exchange_value' => $exchangeValue,
            'deduction_amount' => $deduction,
            'final_adjusted_amount' => $final
        ];
    }
}