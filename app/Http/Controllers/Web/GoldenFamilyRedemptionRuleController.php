<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\GoldenFamilyRedemptionRule;
use Illuminate\Http\Request;

class GoldenFamilyRedemptionRuleController extends Controller
{
    public function index()
    {
        $rules = GoldenFamilyRedemptionRule::with('createdBy')->orderBy('points_required')->get();

        return view('admin.gfc.redemption-rules.index', compact('rules'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'points_required' => 'required|integer|min:1',
            'discount_amount' => 'required|numeric|min:0.01',
        ]);

        GoldenFamilyRedemptionRule::create([
            'points_required' => $request->points_required,
            'discount_amount' => $request->discount_amount,
            'is_active' => true,
            'created_by' => session('admin.id'),
        ]);

        return back()->with('success', 'Redemption rule added.');
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'points_required' => 'required|integer|min:1',
            'discount_amount' => 'required|numeric|min:0.01',
        ]);

        $rule = GoldenFamilyRedemptionRule::findOrFail($id);
        $rule->update([
            'points_required' => $request->points_required,
            'discount_amount' => $request->discount_amount,
        ]);

        return back()->with('success', 'Redemption rule updated.');
    }

    public function toggleStatus(Request $request, $id)
    {
        $rule = GoldenFamilyRedemptionRule::findOrFail($id);
        $rule->update(['is_active' => !$rule->is_active]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['status' => true, 'is_active' => $rule->is_active]);
        }

        return back()->with('success', 'Redemption rule status updated.');
    }
}
