<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Http\Requests\PaymentRequest;
use App\Models\Booking;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Payments: list of receipts and recording a new payment on a booking.
 */
class PaymentController extends Controller
{
    /** Laravel injects the service automatically (constructor promotion). */
    public function __construct(private PaymentService $payments) {}

    /** List payments visible to the user, filtered by the optional ?q= search term. */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Payment::class);

        $payments = Payment::visibleTo($request->user())
            ->search($request->query('q'))
            ->with(['booking.customer', 'receiver'])
            ->orderByDesc('paid_at')
            ->paginate(10)
            ->withQueryString();

        return view('payments.index', compact('payments'));
    }

    /** Record a payment on a booking (validated and authorized by the request). */
    public function store(PaymentRequest $request, Booking $booking): RedirectResponse
    {
        $payment = $this->payments->record($booking, $request->validated(), $request->user());

        $message = "Payment {$payment->receipt_number} recorded.";

        // Reload: the service updated a different copy of the booking
        if ($booking->refresh()->status === BookingStatus::Confirmed) {
            $message .= ' The booking is now fully paid and confirmed.';
        }

        return redirect()
            ->route('bookings.show', $booking)
            ->with('success', $message);
    }
}
