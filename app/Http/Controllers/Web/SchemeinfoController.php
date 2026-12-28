<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\Admin\SchemeinfoService;

class SchemeinfoController extends Controller
{
    protected $service;

    public function __construct(SchemeinfoService $service)
    {
        $this->service = $service;
    }

    // Show scheme details by ID
    public function show($id)
    {
        $scheme = $this->service->getSchemeById($id);

        if (!$scheme) {
            return redirect()->route('admin.schemes')->with('error', 'Scheme not found');
        }

        return view('admin.schemeinfo', compact('scheme'));
    }
}
