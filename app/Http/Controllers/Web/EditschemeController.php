<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\Admin\EditschemeServices;

class EditschemeController extends Controller
{
    protected $service;

    public function __construct(EditschemeServices $service)
    {
        $this->service = $service;
    }

    /**
     * Show edit scheme page
     */
    public function edit($id)
    {
        $scheme = $this->service->getScheme($id);
        return view('admin.editscheme', compact('scheme'));
    }

    /**
     * Update scheme
     */
    public function update(Request $request, $id)
    {
        $rules = [
            'plan_name' => 'required|string',
            'scheme_type' => 'required|in:Saving,Exchange,Investment',
            'exchange_type' => 'nullable',
            'output_type' => 'required|in:Gold,Cash,Anyone',

            'min_amount' => 'nullable|numeric',
            'max_amount' => 'nullable|numeric',
            'min_gold' => 'nullable|numeric',
            'max_gold' => 'nullable|numeric',

            // How often the customer is expected to pay an installment.
            'saving_frequency' => 'required|in:Daily,Weekly,Monthly',

            'plan_tenure_unit' => 'required|in:Weeks,Months,Unlimited',
            // Overall scheme duration (paired with plan_tenure_unit), used
            // only to compute the maturity date. Not required for an
            // Unlimited-duration scheme.
            'plan_tenure' => 'required_unless:plan_tenure_unit,Unlimited|nullable|integer|min:1',
            // max_tenure feeds the same maturity-date calculation as
            // plan_tenure (see UserScheme::isMatured()) — it is never a cap
            // on the number of payments a customer may make.
            'max_tenure' => 'nullable|integer',

            'bonus_applicable' => 'required|in:Yes,No',
            'bonus_type' => 'nullable',
            'bonus_value' => 'nullable|numeric',
            'gift_description' => 'required_if:bonus_type,Gift,Both|nullable|string',


            'early_exit_allowed' => 'required|in:Yes,No',
            'lock_in_period' => 'nullable|integer',

            'plan_status' => 'required|in:Active,Inactive',
        ];

        // Range checks apply only to the pair of fields the selected
        // scheme_type actually uses — the other pair may still hold stale
        // legacy values (or none) and must not be compared against.
        if ($request->scheme_type === 'Saving') {
            $rules['max_amount'] = 'nullable|numeric|gte:min_amount';
        } elseif ($request->scheme_type === 'Exchange') {
            $rules['max_gold'] = 'nullable|numeric|gte:min_gold';
        }

        $request->validate($rules);

        $this->service->updateScheme($id, $request->all());

        return redirect('admin/schemes')
            ->with('success', 'Scheme updated successfully!');
    }

}
