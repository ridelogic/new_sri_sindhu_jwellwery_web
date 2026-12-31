<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\GoldenFamilySetting;
use Illuminate\Http\Request;

/**
 * Super Admin only. Gated at the route level by the role:super_admin
 * middleware — the explicit checks below are a second, independent layer
 * at the controller level, per the requirement that authorization not rely
 * on hiding UI elements alone.
 */
class GoldenFamilySettingController extends Controller
{
    public function index()
    {
        abort_unless(session('admin.role') === 'super_admin', 403, 'You do not have permission to access this page.');

        // latest('id'), not latest() — see GoldenFamilySetting::currentRewardPercentage().
        $setting = GoldenFamilySetting::with('updatedBy')->latest('id')->first();
        $history = GoldenFamilySetting::with('updatedBy')->latest('id')->paginate(15)->withQueryString();

        return view('admin.gfc.settings.index', compact('setting', 'history'));
    }

    public function update(Request $request)
    {
        abort_unless(session('admin.role') === 'super_admin', 403, 'You do not have permission to access this page.');

        $request->validate([
            'reward_percentage' => 'required|numeric|min:0.01|max:100',
        ]);

        // A new row, not an in-place update — golden_family_settings keeps a
        // full history of every percentage change (read via ::latest()),
        // consistent with purchases snapshotting the percentage that was
        // active when they were made: past purchases are never touched.
        GoldenFamilySetting::create([
            'reward_percentage' => $request->reward_percentage,
            'updated_by' => session('admin.id'),
        ]);

        return back()->with('success', 'Global reward percentage updated to ' . $request->reward_percentage . '%. Existing purchases and their points are unaffected.');
    }
}
