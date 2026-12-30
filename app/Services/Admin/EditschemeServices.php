<?php

namespace App\Services\Admin;

use App\Models\Addscheme;

class EditschemeServices
{
    public function getScheme($id)
    {
        return Addscheme::findOrFail($id);
    }

    public function updateScheme($id, $data)
    {
        return Addscheme::where('id', $id)->update([

            'plan_name' => $data['plan_name'],

            'scheme_type' => $data['scheme_type'],

            'exchange_type' => $data['scheme_type'] === 'Exchange'
                ? ($data['exchange_type'] ?? null)
                : null,

            'min_gold' => (
                $data['scheme_type'] === 'Exchange' &&
                in_array($data['exchange_type'] ?? '', ['Gold', 'Both'])
            )
                ? ($data['min_gold'] ?? null)
                : null,

            'max_gold' => (
                $data['scheme_type'] === 'Exchange' &&
                in_array($data['exchange_type'] ?? '', ['Gold', 'Both'])
            )
                ? ($data['max_gold'] ?? null)
                : null,

            'min_amount' => (
                $data['scheme_type'] === 'Saving' ||
                (
                    $data['scheme_type'] === 'Exchange' &&
                    in_array($data['exchange_type'] ?? '', ['Amount', 'Cash', 'Both'])
                )
            )
                ? ($data['min_amount'] ?? null)
                : null,

            // Optional: a blank field means no maximum, so it must be stored
            // as a real NULL, not the empty string the form submits for an
            // untouched number input.
            'max_amount' => (
                (
                    $data['scheme_type'] === 'Saving' ||
                    (
                        $data['scheme_type'] === 'Exchange' &&
                        in_array($data['exchange_type'] ?? '', ['Amount', 'Cash', 'Both'])
                    )
                )
                && ($data['max_amount'] ?? '') !== ''
            )
                ? $data['max_amount']
                : null,


            'saving_frequency' => $data['saving_frequency'],

            'plan_tenure_unit' => $data['plan_tenure_unit'],

            'plan_tenure' => $data['plan_tenure_unit'] === 'Unlimited'
                ? null
                : ($data['plan_tenure'] ?? null),

            'max_tenure' => $data['plan_tenure_unit'] === 'Unlimited'
                ? null
                : ($data['max_tenure'] ?? null),

            'bonus_applicable' => $data['bonus_applicable'],

            'bonus_type' => $data['bonus_applicable'] === 'Yes'
                ? ($data['bonus_type'] ?? 'None')
                : 'None',

            'bonus_value' => (
                ($data['bonus_applicable'] === 'Yes') &&
                (
                    ($data['bonus_type'] ?? '') === 'Discount on Wastage' ||
                    ($data['bonus_type'] ?? '') === 'Both'
                )
            )
                ? ($data['bonus_value'] ?? 0)
                : 0,

            'gift_description' =>
                in_array($data['bonus_type'] ?? '', ['Gift', 'Both'])
                ? ($data['gift_description'] ?? null)
                : null,


            'output_type' => $data['output_type'] ?? 'Money',

            'early_exit_allowed' => $data['early_exit_allowed'],

            'lock_in_period' => $data['early_exit_allowed'] === 'Yes'
                ? ($data['lock_in_period'] ?? null)
                : null,

            'plan_status' => $data['plan_status'],
        ]);
    }
}
