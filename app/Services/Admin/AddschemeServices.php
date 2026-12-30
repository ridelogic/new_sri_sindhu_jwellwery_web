<?php

namespace App\Services\Admin;

use App\Models\Addscheme;

class AddschemeServices
{
    public function createScheme($data)
    {
        return Addscheme::create([
            'plan_name' => $data['plan_name'],
            'scheme_type' => $data['scheme_type'],
            'exchange_type' => $data['exchange_type'] ?? null,

            // Saving — max_amount is optional: a blank field means no
            // maximum, so it must be stored as a real NULL, not the empty
            // string the form submits for an untouched number input.
            'min_amount' => $data['scheme_type'] === 'Saving' ? $data['min_amount'] : null,
            'max_amount' => $data['scheme_type'] === 'Saving' && ($data['max_amount'] ?? '') !== ''
                ? $data['max_amount']
                : null,

            // Exchange
            'min_gold' => $data['scheme_type'] === 'Exchange' ? $data['min_gold'] : null,
            'max_gold' => $data['scheme_type'] === 'Exchange' ? $data['max_gold'] : null,

            'saving_frequency' => $data['saving_frequency'],

            'plan_tenure_unit' => $data['plan_tenure_unit'],
            'plan_tenure' => $data['plan_tenure_unit'] === 'Unlimited'
                ? null
                : ($data['plan_tenure'] ?? null),
            'max_tenure' => $data['plan_tenure_unit'] === 'Unlimited'
                ? null
                : ($data['max_tenure'] ?? null),

            'bonus_applicable' => $data['bonus_applicable'],
            'bonus_type' => $data['bonus_type'] ?? 'None',
            'bonus_value' => $data['bonus_value'] ?? null,
            'gift_description' =>
                in_array($data['bonus_type'] ?? '', ['Gift', 'Both'])
                ? ($data['gift_description'] ?? null)
                : null,

            'output_type' => $data['output_type'],

            'early_exit_allowed' =>
                $data['scheme_type'] === 'Saving' ? $data['early_exit_allowed'] : 'No',
            'lock_in_period' =>
                $data['scheme_type'] === 'Saving' ? ($data['lock_in_period'] ?? null) : null,

            'plan_status' => $data['plan_status'],
        ]);

    }


}
