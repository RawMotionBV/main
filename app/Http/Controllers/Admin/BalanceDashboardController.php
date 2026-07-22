<?php

namespace App\Http\Controllers\Admin;

use App\Services\AdminBalance\BalanceDashboardService;
use App\Support\AdminPermission;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BalanceDashboardController extends AdminController
{
    public function index(Request $request, BalanceDashboardService $service): View
    {
        $this->authorizeAdmin(AdminPermission::BALANCE_VIEW);

        return view('admin.balance.index', [
            'data' => $service->build($request),
        ]);
    }
}
