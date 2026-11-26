{{-- Page: commissions list (read-only). Employees see their own; managers and admins see all. --}}
@extends('layouts.app')

@section('title', 'Commissions')

@section('content')
    <div class="row g-3 mb-3">
        <div class="col-sm-6 col-xl-3">
            <x-stat-card label="Total commissions" :value="number_format($total, 2)" />
        </div>
    </div>

    @if ($commissions->isEmpty())
        <x-empty-state message="No commissions yet. They are created when a booking is fully paid." />
    @else
        <div class="card shadow-sm border-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Date</th>
                            <th>Booking</th>
                            <th>Trip</th>
                            <th>Employee</th>
                            <th class="text-end">Seats commission</th>
                            <th class="text-end">Extras commission</th>
                            <th class="text-end">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($commissions as $commission)
                            <tr>
                                <td class="text-nowrap">{{ $commission->created_at->format('d M Y') }}</td>
                                <td>
                                    <a href="{{ route('bookings.show', $commission->booking) }}">{{ $commission->booking->booking_number }}</a>
                                </td>
                                <td>{{ $commission->booking->trip->code }}</td>
                                <td>{{ $commission->employee->name }}</td>
                                <td class="text-end">
                                    {{ number_format($commission->trip_commission, 2) }}
                                    <span class="text-muted small">({{ $commission->trip_rate }}%)</span>
                                </td>
                                <td class="text-end">
                                    {{ number_format($commission->extras_commission, 2) }}
                                    <span class="text-muted small">({{ $commission->extras_rate }}%)</span>
                                </td>
                                <td class="text-end fw-semibold">{{ number_format($commission->total_commission, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-3">
            {{ $commissions->links() }}
        </div>
    @endif
@endsection
