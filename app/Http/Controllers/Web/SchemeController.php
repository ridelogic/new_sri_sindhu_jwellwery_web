<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\Admin\SchemeService;

use Illuminate\Http\Request;
use App\Models\Scheme;

class SchemeController extends Controller
{
    protected $schemeService;

    public function __construct(SchemeService $schemeService)
    {
        $this->schemeService = $schemeService;
    }

    public function index(Request $request)
    {
        $plans = Scheme::select('plan_name')->distinct()->get();

        $schemes = $this->schemeService->getSchemes($request);

        return view('admin.scheme', compact('schemes', 'plans'));
    }
}
