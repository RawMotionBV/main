<?php

namespace App\Http\Controllers\Admin;

use App\Services\AdminRetention\RetentionDashboardService;
use App\Support\AdminPermission;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RetentionDashboardController extends AdminController
{
    public function index(Request $request, RetentionDashboardService $retention): View
    {
        $this->authorizeAdmin(AdminPermission::RETENTION_VIEW);

        return view('admin.retention.index', [
            'data' => $retention->build($request),
        ]);
    }
}
