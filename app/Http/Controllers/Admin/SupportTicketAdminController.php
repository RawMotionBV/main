<?php

namespace App\Http\Controllers\Admin;

use App\Models\SupportTicket;
use App\Services\Support\AdminSupportDashboardService;
use App\Services\Support\SupportTicketCatalog;
use App\Services\Support\SupportTicketService;
use App\Support\AdminPermission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SupportTicketAdminController extends AdminController
{
    public function index(Request $request, AdminSupportDashboardService $dashboard): View
    {
        $this->authorizeAdmin(AdminPermission::SUPPORT_VIEW);

        return view('admin.support.index', $dashboard->build($request));
    }

    public function show(SupportTicket $supportTicket, AdminSupportDashboardService $dashboard): View
    {
        $this->authorizeAdmin(AdminPermission::SUPPORT_VIEW);

        return view('admin.support.show', $dashboard->detailData($supportTicket));
    }

    public function update(Request $request, SupportTicket $supportTicket, SupportTicketService $tickets): RedirectResponse
    {
        $this->authorizeAdmin(AdminPermission::SUPPORT_MANAGE);

        $data = $request->validate([
            'status' => ['required', 'string', 'in:'.implode(',', SupportTicketCatalog::statuses())],
            'priority' => ['required', 'string', 'in:'.implode(',', SupportTicketCatalog::priorities())],
            'category' => ['required', 'string', 'in:'.implode(',', SupportTicketCatalog::categories())],
            'game_area' => ['nullable', 'string', 'in:'.implode(',', SupportTicketCatalog::gameAreas())],
            'assigned_admin_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'internal_note' => ['nullable', 'string', 'max:5000'],
        ]);

        $tickets->adminUpdate($supportTicket, $request->user(), $data);

        return back()->with('status', __('Ticket updated.'));
    }
}
