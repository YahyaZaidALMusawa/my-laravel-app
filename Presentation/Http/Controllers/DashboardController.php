<?php

namespace Presentation\Http\Controllers;

use BLL\Services\ReportingAnalyticsService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly ReportingAnalyticsService $reporting
    ) {
    }

    public function index(): View
    {
        $summary = $this->reporting->getDashboardSummary();
        $notifications = $this->reporting->getNotifications(10);

        return view('dashboard.index', compact('summary', 'notifications'));
    }
}
