<?php

namespace App\Http\Controllers;

use App\Services\ShipmentTrackingService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly ShipmentTrackingService $trackingService
    ) {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $analytics = $this->trackingService->getDashboardAnalytics($user);

        if ($user->isAdmin()) {
            return view('dashboard.admin', compact('analytics', 'user'));
        }

        return view('dashboard.user', compact('analytics', 'user'));
    }
}
