<?php

namespace App\Http\Controllers\Admin;

use App\Services\AdminAnalytics\AnalyticsTimeRange;
use App\Services\AdminAnalytics\GameAnalyticsService;
use App\Support\AdminPermission;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AnalyticsDashboardController extends AdminController
{
    public function index(Request $request, GameAnalyticsService $analytics): View
    {
        $this->authorizeAdmin(AdminPermission::ANALYTICS_VIEW);

        return view('admin.analytics.index', [
            'data' => $analytics->build($request),
            'selectedRange' => $request->string('range')->toString() ?: AnalyticsTimeRange::PRESET_ROUND,
            'customFrom' => $request->date('from')?->format('Y-m-d'),
            'customTo' => $request->date('to')?->format('Y-m-d'),
        ]);
    }
}
