<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\SiteInfo;
use App\Services\Admin\DashboardService;
use Illuminate\Http\Request;

class GoldRateController extends Controller
{
    protected $service;

    public function __construct(DashboardService $service)
    {
        $this->service = $service;
    }

    public function index()
    {
        $siteInfo = SiteInfo::first() ?? new SiteInfo();

        return view('admin.daily-rates', [
            'siteInfo' => $siteInfo,
        ]);
    }

    public function updateGold22k(Request $request)
    {
        $request->validate([
            'gold_rate_22k' => 'required|numeric|min:0.01',
        ]);

        $this->service->updateSiteInfo([
            'gold_rate_22k' => $request->gold_rate_22k,
        ]);

        return back()->with('success', 'Gold 22K rate updated successfully.');
    }

    public function updateGold24k(Request $request)
    {
        $request->validate([
            'gold_rate_24k' => 'required|numeric|min:0.01',
        ]);

        $this->service->updateSiteInfo([
            'gold_rate_24k' => $request->gold_rate_24k,
        ]);

        return back()->with('success', 'Gold 24K rate updated successfully.');
    }

    public function updateSilver(Request $request)
    {
        $request->validate([
            'silver_rate' => 'required|numeric|min:0.01',
        ]);

        $this->service->updateSiteInfo([
            'silver_rate' => $request->silver_rate,
        ]);

        return back()->with('success', 'Silver rate updated successfully.');
    }
}
