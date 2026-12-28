<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\SchemePayment;
use App\Models\User;
use App\Models\Scheme;

class UserPaymentReportController extends Controller
{
    public function index(Request $request)
    {
        // Users Dropdown
        $usersList = User::select('id', 'first_name', 'mobile_no')
            ->orderBy('first_name')
            ->get();

        // Schemes Dropdown
        $schemesList = Scheme::select('id', 'plan_name')
            ->orderBy('plan_name')
            ->get();

        // Payments Query
        $payments = SchemePayment::with(['user', 'scheme', 'enteredBy'])
            ->when($request->user_id, function ($query) use ($request) {
                $query->where('user_id', (int)$request->user_id);
            })
            ->when($request->scheme_id, function ($query) use ($request) {
                $query->where('scheme_id', (int)$request->scheme_id);
            })
            ->when($request->payment_type, function ($query) use ($request) {
                $query->where('payment_type', $request->payment_type);
            })
            ->when($request->payment_status !== null && $request->payment_status !== '', function ($query) use ($request) {
                $query->where('payment_status', (int)$request->payment_status);
            })
            ->when($request->from_date, function ($query) use ($request) {
                $query->whereDate('paid_at', '>=', $request->from_date);
            })
            ->when($request->to_date, function ($query) use ($request) {
                $query->whereDate('paid_at', '<=', $request->to_date);
            })
            ->latest()
            ->paginate(5);

        return view('admin.payment_history', compact(
            'payments',
            'usersList',
            'schemesList'
        ));
    }
}