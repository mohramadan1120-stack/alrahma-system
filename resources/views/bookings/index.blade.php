{{-- Page: bookings list with search, status filter and payment progress --}}
@extends('layouts.app')

@section('title', 'Bookings')

@section('content')
    <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
        <x-search-bar :action="route('bookings.index')" placeholder="Search by booking number or customer" />

        @can('create', App\Models\Booking::class)
            <a href="{{ route('bookings.create') }}" class="btn btn-primary">New booking</a>
        @endcan
    </div>

    {{-- Status filter: keeps the current search term when switching --}}
    <div class="btn-group btn-group-sm mb-3" role="group" aria-label="Filter by status">
        <a href="{{ route('bookings.index', ['q' => request('q')]) }}"
           class="btn {{ $activeStatus ? 'btn-outline-secondary' : 'btn-secondary' }}">All</a>
        @foreach ($statuses as $status)
            <a href="{{ route('bookings.index', ['q' => request('q'), 'status' => $status->value]) }}"
               class="btn {{ $activeStatus === $status ? 'btn-secondary' : 'btn-outline-secondary' }}">{{ $status->label() }}</a>
        @endforeach
    </div>

    @if ($bookings->isEmpty())
        <x-empty-state :message="request('q') || $activeStatus ? 'No bookings match your filters.' : 'No bookings yet.'" />
    @else
        <div class="card shadow-sm border-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Booking</th>
                            <th>Customer</th>
                            <th>Trip</th>
                            <th class="text-center">Seats</th>
                            <th class="text-end">Total</th>
                            <th class="text-end">Paid</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($bookings as $booking)
                            <tr>
                                <td class="fw-semibold">{{ $booking->booking_number }}</td>
                                <td>{{ $booking->customer->full_name }}</td>
                                <td>{{ $booking->trip->code }} <span class="text-muted">- {{ $booking->trip->destination->name }}</span></td>
                                <td class="text-center">{{ $booking->seats }}</td>
                                <td class="text-end">{{ number_format($booking->total_amount, 2) }}</td>
                                {{-- paid_total comes from withSum() in the controller (null when no payments) --}}
                                <td class="text-end">{{ number_format($booking->paid_total ?? 0, 2) }}</td>
                                <td>
                                    <x-status-badge :label="$booking->status->label()" :color="$booking->status->color()" />
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('bookings.show', $booking) }}" class="btn btn-sm btn-outline-primary">View</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-3">
            {{ $bookings->links() }}
        </div>
    @endif
@endsection
