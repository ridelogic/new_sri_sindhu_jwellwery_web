<?php

namespace App\Services\Admin;

use App\Models\Scheme;
use Illuminate\Http\Request;

class SchemeService
{
    public function getSchemes(Request $request)
    {
        $query = Scheme::orderBy('created_at', 'desc');

        // Plan filter
        if ($request->filled('plan')) {
            $query->where('plan_name', $request->plan);
        }

        // Scheme type filter
        if ($request->filled('scheme_type')) {
            $query->where('scheme_type', $request->scheme_type);
        }

        // Tenure unit filter
        if ($request->filled('tenure_unit')) {
            $query->where('plan_tenure_unit', $request->tenure_unit);
        }

        // Status filter
        if ($request->filled('status')) {
            $query->where('plan_status', $request->status);
        }

        return $query->paginate(5)->withQueryString();
    }
}
