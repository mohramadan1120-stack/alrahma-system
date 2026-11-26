{{-- Page: list of trips with seat usage and actions --}}
@extends('layouts.app')

@section('title', 'Trips')

@section('content')
    @can('create', App\Models\Trip::class)
        <div class="d-flex justify-content-end mb-3">
            <a href="{{ route('trips.create') }}" class="btn btn-primary">Open a trip</a>
        </div>
    @endcan

    @if ($trips->isEmpty())
        <x-empty-state message="No trips yet." />
    @else
        <div class="card shadow-sm border-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Code</th>
                            <th>Destination</th>
                            <th>Departs from</th>
                            <th>Dates</th>
                            <th>Type</th>
                            <th class="text-end">Seat price</th>
                            <th class="text-center">Seats</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($trips as $trip)
                            <tr>
                                <td class="fw-semibold">{{ $trip->code }}</td>
                                <td>{{ $trip->destination->name }}</td>
                                <td>{{ $trip->departureCenter->name }}</td>
                                <td class="text-nowrap">
                                    {{ $trip->start_date->format('d M Y') }} &ndash; {{ $trip->end_date->format('d M Y') }}
                                </td>
                                <td>{{ $trip->type->label() }}</td>
                                <td class="text-end">{{ number_format($trip->base_price, 2) }}</td>
                                {{-- booked_seats comes from withSum() in the controller (null when no bookings) --}}
                                <td class="text-center">{{ $trip->booked_seats ?? 0 }} / {{ $trip->capacity }}</td>
                                <td>
                                    <x-status-badge :label="$trip->status->label()" :color="$trip->status->color()" />
                                </td>
                                {{-- Row actions: each button is shown only if the policy allows it --}}
                                <td class="text-end text-nowrap">
                                    @can('create', App\Models\Booking::class)
                                        @if ($trip->status === App\Enums\TripStatus::Open)
                                            <a href="{{ route('bookings.create', ['trip' => $trip->id]) }}"
                                                class="btn btn-sm btn-outline-success">Book</a>
                                        @endif
                                    @endcan
                                    @can('update', $trip)
                                        <a href="{{ route('trips.edit', $trip) }}"
                                            class="btn btn-sm btn-outline-primary">Edit</a>
                                    @endcan

                                    @can('close', $trip)
                                        <form method="POST" action="{{ route('trips.close', $trip) }}" class="d-inline"
                                            onsubmit="return confirm('Close this trip? It can no longer be booked or edited.')">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Close</button>
                                        </form>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-3">
            {{ $trips->links() }}
        </div>
    @endif
@endsection
