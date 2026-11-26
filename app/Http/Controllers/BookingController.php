<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Enums\PaymentMethod;
use App\Enums\ServiceOption;
use App\Enums\TripStatus;
use App\Http\Requests\BookingRequest;
use App\Models\Booking;
use App\Models\Customer;
use App\Models\Trip;
use App\Services\BookingFormOptions;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Bookings: list, create, show and cancel.
 *
 * Business rules live in BookingService, validation in BookingRequest,
 * permissions in BookingPolicy.
 */
class BookingController extends Controller
{
    public function __construct(
        private BookingService $bookings,
        private BookingFormOptions $options,
    ) {}

    /** List bookings visible to the user, filtered by ?q= and ?status=. */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Booking::class);

        // tryFrom returns null for anything that is not a valid status, so bad input is ignored
        $status = BookingStatus::tryFrom((string) $request->query('status'));

        $bookings = Booking::visibleTo($request->user())
            ->search($request->query('q'))
            ->when($status, fn($query) => $query->where('status', $status->value))
            ->with(['trip.destination', 'customer'])
            // paid_total = sum of the booking's payments, computed in the same query
            ->withSum('payments as paid_total', 'amount')
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('bookings.index', [
            'bookings' => $bookings,
            'statuses' => BookingStatus::cases(),
            'activeStatus' => $status,
        ]);
    }

    /** Show the new-booking form, optionally with a trip pre-selected (?trip=uuid). */
    public function create(Request $request): View
    {
        Gate::authorize('create', Booking::class);

        return view('bookings.create', [
            // Unsaved model holding the default values of the shared fields
            'defaults' => new Booking([
                'seats' => 1,
                'transport_type' => ServiceOption::Land,
                'room_type' => ServiceOption::Double,
            ]),
            'selectedTrip' => $request->query('trip'),
            ...$this->options->get(),
        ]);
    }

    /** Create the booking (validated and authorized by the request). */
    public function store(BookingRequest $request): RedirectResponse
    {
        $booking = $this->bookings->create($request->validated(), $request->user());

        return redirect()
            ->route('bookings.show', $booking)
            ->with('success', "Booking {$booking->booking_number} created. Record a payment to confirm it.");
    }

    /** Show one booking with its payments. */
    public function show(Booking $booking): View
    {
        Gate::authorize('view', $booking);

        $booking->load([
            'trip.destination',
            'trip.departureCenter',
            'customer',
            'creator',
            'payments.receiver',
            'commission',
            'evaluation',
        ]);

        return view('bookings.show', [
            'booking' => $booking,
            'paymentMethods' => PaymentMethod::options(),
        ]);
    }

    /** Cancel a pending booking and release its seats. */
    public function cancel(Booking $booking): RedirectResponse
    {
        Gate::authorize('cancel', $booking);

        $this->bookings->cancel($booking);

        return redirect()
            ->route('bookings.show', $booking)
            ->with('success', "Booking {$booking->booking_number} cancelled.");
    }
}
