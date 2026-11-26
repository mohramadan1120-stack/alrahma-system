{{-- Page: saved quotes with their state and the convert-to-booking action --}}
@extends('layouts.app')

@section('title', 'Quotes')

@section('content')
    <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
        <x-search-bar :action="route('quotes.index')" placeholder="Search by customer name, phone or email" />

        @can('create', App\Models\SavedQuote::class)
            <a href="{{ route('quotes.create') }}" class="btn btn-primary">New quote</a>
        @endcan
    </div>

    @if ($quotes->isEmpty())
        <x-empty-state :message="request('q') ? 'No quotes match your search.' : 'No quotes yet.'" />
    @else
        <div class="card shadow-sm border-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Customer</th>
                            <th>Trip</th>
                            <th class="text-center">Seats</th>
                            <th class="text-end">Total</th>
                            <th>Valid until</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($quotes as $quote)
                            <tr>
                                <td>{{ $quote->customer->full_name }}</td>
                                <td>{{ $quote->trip->code }} <span class="text-muted">-
                                        {{ $quote->trip->destination->name }}</span></td>
                                <td class="text-center">{{ $quote->seats }}</td>
                                <td class="text-end">{{ number_format($quote->total_amount, 2) }}</td>
                                <td class="text-nowrap">{{ $quote->valid_until->format('d M Y') }}</td>
                                <td>
                                    @if ($quote->isConverted())
                                        <x-status-badge label="Converted" color="success" />
                                    @elseif ($quote->isExpired())
                                        <x-status-badge label="Expired" color="secondary" />
                                    @else
                                        <x-status-badge label="Active" color="primary" />
                                    @endif
                                </td>
                                <td class="text-end text-nowrap">
                                    @if ($quote->isConverted())
                                        <a href="{{ route('bookings.show', $quote->booking) }}"
                                            class="btn btn-sm btn-outline-primary">View booking</a>
                                    @endif

                                    @can('convert', $quote)
                                        <form method="POST" action="{{ route('quotes.convert', $quote) }}" class="d-inline"
                                            onsubmit="return confirm('Convert this quote into a booking at today\'s prices?')">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-success">Convert to booking</button>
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
            {{ $quotes->links() }}
        </div>
    @endif
@endsection
