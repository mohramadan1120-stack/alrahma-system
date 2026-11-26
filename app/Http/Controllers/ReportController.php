<?php

namespace App\Http\Controllers;

use App\Services\ReportService;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Reports page: numbers, charts and rankings for managers and admins.
 */
class ReportController extends Controller
{
    public function __construct(private ReportService $reports) {}

    public function index(): View
    {
        // Spatie registers every permission as a Gate, so the permission name works directly
        Gate::authorize('view reports');

        return view('reports.index', [
            'summary' => $this->reports->summary(),
            'revenue' => $this->reports->revenueByMonth(),
            'statuses' => $this->reports->bookingsByStatus(),
            'destinations' => $this->reports->topDestinations(),
            'employees' => $this->reports->employeePerformance(),
            'trips' => $this->reports->upcomingTrips(),
        ]);
    }
}
