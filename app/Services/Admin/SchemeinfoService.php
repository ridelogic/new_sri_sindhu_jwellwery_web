<?php

namespace App\Services\Admin;

use App\Models\Scheme;

class SchemeinfoService
{
    public function getSchemeById($id)
    {
        return Scheme::find($id);
    }
}
