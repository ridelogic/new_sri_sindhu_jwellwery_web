<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Scheme;

class HomeController extends Controller
{
    public function index()
    {
        $today = now();

        // Every Active plan — Saving and Exchange alike, regardless of name.
        // Business decision: a plan's name or type is never a reason to hide
        // it from customers; only plan_status controls visibility here.
        $plans = Scheme::where('plan_status', 'Active')
            ->orderBy('id')
            ->get();

        return view('frontend.home', [
            'today' => $today,
            'plans' => $plans,
        ]);
    }

    /**
     * Dedicated public Gold Rate page. Reads the same siteSettings rate
     * fields (gold_rate_22k, gold_rate_24k, silver_rate) as the homepage
     * header bar, via the same shared view composer, so the two can never
     * drift apart.
     */
    public function goldRate()
    {
        return view('frontend.gold-rate');
    }
}
