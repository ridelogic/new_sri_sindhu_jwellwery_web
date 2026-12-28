<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Exchangeapproval;
use Illuminate\Http\Request;

class ExchangeApprovalController extends Controller
{
    public function index()
    {
        // scheme_type is stored as 'Exchange' (confirmed via real data); the
        // exact case is required under a case-sensitive collation, and was
        // previously 'exchange' here, which only matched by accident under
        // MySQL's default case-insensitive collation.
        $requests = Exchangeapproval::with(['user', 'scheme'])
            ->whereHas('scheme', function ($query) {
                $query->where('scheme_type', 'Exchange');
            })
            ->get();

        return view('admin.exchange-approval', compact('requests'));
    }

    public function approve(Request $request, $id)
    {
        $record = Exchangeapproval::findOrFail($id);

        // An exchange already approved or rejected is finalized: processing
        // it again would silently overwrite the original approved_by/
        // approved_at/exchange_value figures with a second, possibly
        // different set of numbers.
        if ($record->exchange_status != 0) {
            return back()->with('error', 'This exchange request has already been '
                . ($record->exchange_status == 1 ? 'approved' : 'rejected')
                . ' and cannot be processed again.');
        }

        $request->validate([
            'exchange_image' => 'required|image|mimes:jpg,jpeg,png,webp|max:2048',
            'net_gold_weight' => 'required|numeric|min:0.001',
            'todays_gold_rate' => 'required|numeric|min:0.01',
            'purity_percentage' => 'required|numeric|min:0.01|max:100',
            'melting_deduction_percent' => 'required|numeric|min:0|max:100',
        ]);

        //  Calculation
        $exchangeValue =
            $request->net_gold_weight *
            $request->todays_gold_rate *
            ($request->purity_percentage / 100);

        $deduction =
            ($exchangeValue * $request->melting_deduction_percent) / 100;

        $afterDeduction = $exchangeValue - $deduction;

        $final =
            $afterDeduction -
            ($request->making_charges ?? 0) -
            ($request->gst_amount ?? 0) -
            ($request->stone_charges ?? 0);

        //  IMAGE UPLOAD
        $imagePath = null;

        if ($request->hasFile('exchange_image')) {

            $file = $request->file('exchange_image');
            $destinationPath = public_path('uploads/exchangegold');

            if (!file_exists($destinationPath)) {
                mkdir($destinationPath, 0777, true);
            }

            $fileName = $record->user_id . '_' . time() . '.' . $file->getClientOriginalExtension();
            $file->move($destinationPath, $fileName);

            $imagePath = 'uploads/exchangegold/' . $fileName;
        }

        $record->update([
            'purity_karat' => $request->purity_karat,
            'purity_percentage' => $request->purity_percentage,
            'gross_weight' => $request->gross_weight,
            'net_gold_weight' => $request->net_gold_weight,
            'todays_gold_rate' => $request->todays_gold_rate,
            'melting_deduction_percent' => $request->melting_deduction_percent,
            'exchange_type' => $request->exchange_type,
            'making_charges' => $request->making_charges,
            'gst_amount' => $request->gst_amount,
            'stone_charges' => $request->stone_charges,
            'exchange_value' => $exchangeValue,
            'deduction_amount' => $deduction,
            'final_adjusted_amount' => $final,
            'exchange_image' => $imagePath,
            'exchange_status' => 1, // approved
            'status' => 1, // scheme closed
            'closed_at' => now('Asia/Kolkata'), // Indian time
            'approved_by' => session('admin.id'),
            'approved_at' => now('Asia/Kolkata'),
            'admin_remarks' => $request->admin_remarks,
        ]);

        return back()->with('success', 'Exchange Approved Successfully');
    }

    public function reject(Request $request, $id)
    {
        $record = Exchangeapproval::findOrFail($id);

        // Same finalization guard as approve(): a decided exchange (either
        // already approved or already rejected) must not be re-decided,
        // which would overwrite its approved_by/approved_at audit trail.
        if ($record->exchange_status != 0) {
            return back()->with('error', 'This exchange request has already been '
                . ($record->exchange_status == 1 ? 'approved' : 'rejected')
                . ' and cannot be processed again.');
        }

        $request->validate([
            'admin_remarks' => 'nullable|string|max:1000',
        ]);

        $record->update([
            'exchange_status' => 2, // rejected
            'status' => 1, // scheme closed
            'closed_at' => now('Asia/Kolkata'), // Indian time
            'approved_by' => session('admin.id'),
            'approved_at' => now('Asia/Kolkata'),
            'admin_remarks' => $request->admin_remarks,
        ]);

        return back()->with('success', 'Exchange Rejected Successfully');
    }
}