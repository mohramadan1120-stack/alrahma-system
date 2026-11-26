<?php

namespace App\Http\Controllers;

use App\Enums\TripType;
use App\Http\Requests\TripRequest;
use App\Models\DepartureCenter;
use App\Models\Destination;
use App\Models\Trip;
use App\Services\TripService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Trips: list, open, edit and close.
 *
 * The controller only receives requests and answers; the business rules
 * live in TripService, validation in TripRequest, permissions in TripPolicy.
 */
class TripController extends Controller
{
    // Laravel injects the service automatically (constructor promotion). 
    public function __construct(private TripService $trips) {}

    // List trips, newest first, with how many seats are booked. 
    public function index(): View
    {
        Gate::authorize('viewAny', Trip::class);

        $trips = Trip::with(['destination', 'departureCenter'])
            // booked_seats = sum of seats of non-cancelled bookings, computed in the same query
            ->withSum(
                ['bookings as booked_seats' => fn($query) => $query->where('status', '!=', 'cancelled')],
                'seats'
            )
            ->orderByDesc('start_date')
            ->paginate(10);

        return view('trips.index', compact('trips'));
    }

    // Show the empty form. 
    public function create(): View
    {
        Gate::authorize('create', Trip::class);

        $trip = new Trip(['type' => TripType::Standard]);

        return view('trips.create', [
            'trip' => $trip,
            'prices' => [],
            ...$this->formOptions($trip),
        ]);
    }

    // Open a new trip (validated and authorized by the request).
    public function store(TripRequest $request): RedirectResponse
    {
        $trip = $this->trips->create($request->validated(), $request->user());

        return redirect()
            ->route('trips.index')
            ->with('success', "Trip {$trip->code} opened successfully.");
    }

    // Show the form filled with the trip's current values and prices.
    public function edit(Trip $trip): View
    {
        Gate::authorize('update', $trip);

        // ['air' => '800.00', ...] so the form can read each price by its option
        $prices = $trip->servicePrices
            ->mapWithKeys(fn($price) => [$price->service_option->value => $price->price]);

        return view('trips.edit', [
            'trip' => $trip,
            'prices' => $prices,
            ...$this->formOptions($trip),
        ]);
    }

    // Save changes (validated and authorized by the request).
    public function update(TripRequest $request, Trip $trip): RedirectResponse
    {
        $this->trips->update($trip, $request->validated());

        return redirect()
            ->route('trips.index')
            ->with('success', "Trip {$trip->code} updated successfully.");
    }

    // Close a trip: it can no longer be booked or edited.
    public function close(Trip $trip): RedirectResponse
    {
        Gate::authorize('close', $trip);

        $this->trips->close($trip);

        return redirect()
            ->route('trips.index')
            ->with('success', "Trip {$trip->code} closed.");
    }

    
     // Dropdown data for the form.
     // Inactive destinations/centers are hidden, except the one the trip already uses.
     
    private function formOptions(Trip $trip): array
    {
        return [
            'destinations' => Destination::where('is_active', true)
                ->orWhere('id', $trip->destination_id)
                ->orderBy('name')
                ->pluck('name', 'id'),
            'departureCenters' => DepartureCenter::where('is_active', true)
                ->orWhere('id', $trip->departure_center_id)
                ->orderBy('name')
                ->pluck('name', 'id'),
            'types' => TripType::options(),
        ];
    }
}
