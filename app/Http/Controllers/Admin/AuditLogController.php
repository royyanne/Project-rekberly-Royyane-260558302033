<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminLog;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(): View
    {
        $logs = AdminLog::query()
            ->with('admin')
            ->latest('created_at')
            ->paginate(20);

        return view('admin.audit-logs.index', compact('logs'));
    }
}
