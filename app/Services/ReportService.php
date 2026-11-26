<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Evaluation;
use App\Models\Payment;
use App\Models\Trip;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Figures for the reports page. Everything is read-only.
 */
class ReportService
{
    /**
     * Headline numbers.
     *
     * @return array{revenue: float, outstanding: float, confirmed: int, rating: float|null}
     */
    public function summary(): array
    {
        $pending = BookingStatus::Pending->value;

        $pendingTotal = (float) Booking::where('status', $pending)->sum('total_amount');
        $pendingPaid = (float) Payment::whereHas('booking', fn($q) => $q->where('status', $pending))->sum('amount');

        return [
            'revenue' => (float) Payment::sum('amount'),
            // What customers still owe on bookings that are not fully paid yet
            'outstanding' => round($pendingTotal - $pendingPaid, 2),
            'confirmed' => Booking::where('status', BookingStatus::Confirmed->value)->count(),
            'rating' => Evaluation::whereNotNull('submitted_at')->avg('rating'),
        ];
    }

    /**
     * Money received per month for the last $months months, oldest first.
     * Grouped in PHP (not SQL) so it works on any database.
     *
     * @return array{labels: array, values: array}
     */
    public function revenueByMonth(int $months = 6): array
    {
        $start = now()->startOfMonth()->subMonths($months - 1);

        $totals = Payment::where('paid_at', '>=', $start)
            ->get(['amount', 'paid_at'])
            ->groupBy(fn(Payment $payment) => $payment->paid_at->format('Y-m'))
            ->map(fn($group) => round((float) $group->sum('amount'), 2));

        $labels = [];
        $values = [];

        // Walk every month so months without payments appear as 0
        for ($i = 0; $i < $months; $i++) {
            $month = $start->copy()->addMonths($i);

            $labels[] = $month->format('M Y');
            $values[] = $totals[$month->format('Y-m')] ?? 0;
        }

        return ['labels' => $labels, 'values' => $values];
    }

    /**
     * Number of bookings in each status, in the enum's order.
     *
     * @return array{labels: array, values: array}
     */
    public function bookingsByStatus(): array
    {
        $counts = Booking::query()->toBase()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return [
            'labels' => array_map(fn(BookingStatus $status) => $status->label(), BookingStatus::cases()),
            'values' => array_map(fn(BookingStatus $status) => (int) ($counts[$status->value] ?? 0), BookingStatus::cases()),
        ];
    }

    /**
     * Destinations ranked by seats booked (cancelled bookings excluded).
     */
    public function topDestinations(int $limit = 5): Collection
    {
        return DB::table('bookings')
            ->join('trips', 'trips.id', '=', 'bookings.trip_id')
            ->join('destinations', 'destinations.id', '=', 'trips.destination_id')
            ->where('bookings.status', '!=', BookingStatus::Cancelled->value)
            ->groupBy('destinations.id', 'destinations.name')
            ->selectRaw('destinations.name as name, count(bookings.id) as bookings, sum(bookings.seats) as seats, sum(bookings.total_amount) as revenue')
            ->orderByDesc('seats')
            ->limit($limit)
            ->get();
    }

    /**
     * Sales employees ranked by the commission they earned.
     */
    public function employeePerformance(): Collection
    {
        return DB::table('commissions')
            ->join('users', 'users.id', '=', 'commissions.employee_id')
            ->groupBy('users.id', 'users.name')
            ->selectRaw('users.name as name, count(commissions.id) as bookings, sum(commissions.total_commission) as commission')
            ->orderByDesc('commission')
            ->get();
    }

    /**
     * Next departing trips with how full they are.
     */
    public function upcomingTrips(int $limit = 5): Collection
    {
        return Trip::with('destination')
            ->withSum(
                ['bookings as booked_seats' => fn($q) => $q->where('status', '!=', BookingStatus::Cancelled->value)],
                'seats'
            )
            ->whereDate('start_date', '>=', today())
            ->orderBy('start_date')
            ->limit($limit)
            ->get()
            ->map(function (Trip $trip) {
                $booked = (int) ($trip->booked_seats ?? 0);

                return [
                    'code' => $trip->code,
                    'destination' => $trip->destination->name,
                    'date' => $trip->start_date->format('d M Y'),
                    'booked' => $booked,
                    'capacity' => $trip->capacity,
                    'percent' => $trip->capacity > 0 ? (int) round($booked / $trip->capacity * 100) : 0,
                ];
            });
    }
}
