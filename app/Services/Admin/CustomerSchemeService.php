<?php

namespace App\Services\Admin;

use App\Models\CustomerScheme;
use Illuminate\Http\Request;

class CustomerSchemeService
{
    public function getCustomerSchemes(Request $request)
    {
        $query = CustomerScheme::with(['user', 'scheme']);

        if ($request->filled('user')) {
            $query->where('user_id', $request->user);
        }

        if ($request->filled('scheme')) {
            $query->where('scheme_id', $request->scheme);
        }

        // MOBILE NUMBER SEARCH
        if ($request->filled('mobile')) {
            $query->whereHas('user', function ($q) use ($request) {
                $q->where('mobile_no', 'like', '%' . $request->mobile . '%');
            });
        }

        // STATUS FILTER
        if ($request->filled('status')) {

            // COMPLETED (status 1 and 2)
            if ($request->status == 1) {
                $query->whereIn('status', [1, 2]);
            }

            // ONGOING
            if ($request->status == 0) {
                $query->where('status', 0);
            }
        }


        return $query->orderBy('created_at', 'desc')->paginate(5);
    }

}
