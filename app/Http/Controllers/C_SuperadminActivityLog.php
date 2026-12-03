<?php

namespace App\Http\Controllers;

use App\Models\M_ActivityLog;
use Illuminate\View\View;

class C_SuperadminActivityLog extends Controller
{
    public function index(): View
    {
        $logs = M_ActivityLog::with('user')->latest()->paginate(20);

        return view('superadmin.logs.V_index', compact('logs'));
    }
}
