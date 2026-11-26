<?php

namespace App\Http\Controllers;

use App\Enums\ServiceOption;
use App\Http\Requests\QuoteRequest;
use App\Models\Booking;
use App\Models\SavedQuote;
use App\Services\BookingFormOptions;
use App\Services\QuoteService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Saved quotes: list, make a new one, and convert one into a booking.
 */
class QuoteController extends Controller
{
    public function __construct(
        private QuoteService $quotes,
        private BookingFormOptions $options,
    ) {}

    /** List quotes, filtered by the optional ?q= customer search. */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', SavedQuote::class);

        $quotes = SavedQuote::search($request->query('q'))
            ->with(['customer', 'trip.destination', 'booking'])
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('quotes.index', compact('quotes'));
    }

    /** Show the new-quote form. */
    public function create(Request $request): View
    {
        Gate::authorize('create', SavedQuote::class);

        return view('quotes.create', [
            'defaults' => new Booking([
                'seats' => 1,
                'transport_type' => ServiceOption::Land,
                'room_type' => ServiceOption::Double,
            ]),
            'selectedTrip' => $request->query('trip'),
            ...$this->options->get(),
        ]);
    }

    /** Price and save the quote (validated and authorized by the request). */
    public function store(QuoteRequest $request): RedirectResponse
    {
        $quote = $this->quotes->create($request->validated(), $request->user());

        return redirect()
            ->route('quotes.index')
            ->with('success', sprintf(
                'Quote saved: total %s, valid until %s.',
                number_format($quote->total_amount, 2),
                $quote->valid_until->format('d M Y'),
            ));
    }

    /** Convert a quote into a pending booking. */
    public function convert(Request $request, SavedQuote $quote): RedirectResponse
    {
        Gate::authorize('convert', $quote);

        try {
            $booking = $this->quotes->convert($quote, $request->user());
        } catch (ValidationException $e) {
            // The list page has no form fields, so show the first message as a banner
            return back()->with('error', collect($e->errors())->flatten()->first());
        }

        return redirect()
            ->route('bookings.show', $booking)
            ->with('success', "Booking {$booking->booking_number} created from the quote. Record a payment to confirm it.");
    }
}
