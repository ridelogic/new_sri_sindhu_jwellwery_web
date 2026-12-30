<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\Admin\AddschemeServices;

class AddschemeController extends Controller
{
    protected $addschemeService;

    public function __construct(AddschemeServices $addschemeService)
    {
        $this->addschemeService = $addschemeService;
    }

    // Show Add Scheme page
    public function index()
    {
        return view('admin.Addscheme');
    }

    // Store scheme
    public function store(Request $request)
    {
        $request->validate([
            'plan_name' => 'required|string',
            'scheme_type' => 'required|in:Saving,Exchange',

            'min_amount' => 'required_if:scheme_type,Saving|nullable|numeric',
            // Optional: the minimum starting contribution has no ceiling
            // unless the admin explicitly sets one here.
            'max_amount' => 'nullable|numeric|gte:min_amount',
            'min_gold' => 'required_if:scheme_type,Exchange|nullable|numeric',
            'max_gold' => 'required_if:scheme_type,Exchange|nullable|numeric|gte:min_gold',

            'exchange_type' => 'required_if:scheme_type,Exchange|nullable',

            // How often the customer is expected to pay an installment.
            'saving_frequency' => 'required|in:Daily,Weekly,Monthly',

            // Overall scheme duration (paired with plan_tenure_unit below),
            // used only to compute the maturity date. Not required for an
            // Unlimited-duration scheme.
            'plan_tenure' => 'required_unless:plan_tenure_unit,Unlimited|nullable|integer|min:1',

            'plan_tenure_unit' => 'required',
            // max_tenure feeds the same maturity-date calculation as
            // plan_tenure (see UserScheme::isMatured()) — it is never a cap
            // on the number of payments a customer may make.
            'max_tenure' => 'nullable|integer',

            'bonus_applicable' => 'required',
            'bonus_type' => 'nullable',
            'bonus_value' => 'nullable|numeric',
            'gift_description' => 'required_if:bonus_type,Gift,Both|nullable|string',

            'early_exit_allowed' => 'nullable',
            'lock_in_period' => 'nullable|integer',

            'output_type' => 'required',
            'plan_status' => 'required',
        ]);


        $this->addschemeService->createScheme($request->all());

        return redirect('/admin/schemes')
            ->with('success', 'Scheme added successfully!');
    }
}
