<?php

namespace App\Http\Controllers;

use App\Services\DashboardAnalyticsService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly DashboardAnalyticsService $analytics) {}

    public function index(): View
    {
        return view('dashboard.index', [
            'data' => $this->analytics->getDashboardData(),
        ]);
    }
}
