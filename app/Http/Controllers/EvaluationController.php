<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Evaluation;
use App\Services\EvaluationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Staff side of evaluations: read the results and generate customers' links.
 */
class EvaluationController extends Controller
{
    public function __construct(private EvaluationService $evaluations) {}

    /** List evaluations with the headline figures. */
    public function index(): View
    {
        Gate::authorize('viewAny', Evaluation::class);

        $answered = Evaluation::whereNotNull('submitted_at');

        return view('evaluations.index', [
            'sent' => Evaluation::count(),
            'submitted' => (clone $answered)->count(),
            'average' => (clone $answered)->avg('rating'),
            'evaluations' => Evaluation::with(['booking.customer', 'booking.trip.destination'])
                ->latest('sent_at')
                ->paginate(10),
        ]);
    }

    /** Generate the evaluation link of a booking. */
    public function store(Booking $booking): RedirectResponse
    {
        Gate::authorize('create', Evaluation::class);

        $this->evaluations->request($booking);

        return redirect()
            ->route('bookings.show', $booking)
            ->with('success', 'Evaluation link created. Share it with the customer.');
    }
}
