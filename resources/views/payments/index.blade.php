{{-- Page: receipts list. Customers only see payments on their own bookings. --}}
@extends('layouts.app')

@section('title', 'Payments')

@section('content')
    <div class="mb-3">
        <x-search-bar :action="route('payments.index')" placeholder="Search by receipt number or customer" />
    </div>

    @if ($payments->isEmpty())
        <x-empty-state :message="request('q') ? 'No payments match your search.' : 'No payments yet.'" />
    @else
        <div class="card shadow-sm border-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Receipt</th>
                            <th>Date</th>
                            <th>Booking</th>
                            <th>Customer</th>
                            <th>Method</th>
                            <th>Received by</th>
                            <th class="text-end">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($payments as $payment)
                            <tr>
                                <td class="fw-semibold">{{ $payment->receipt_number }}</td>
                                <td class="text-nowrap">{{ $payment->paid_at->format('d M Y H:i') }}</td>
                                <td>
                                    <a href="{{ route('bookings.show', $payment->booking) }}">{{ $payment->booking->booking_number }}</a>
                                </td>
                                <td>{{ $payment->booking->customer->full_name }}</td>
                                <td>{{ $payment->method->label() }}</td>
                                <td>{{ $payment->receiver->name }}</td>
                                <td class="text-end">{{ number_format($payment->amount, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-3">
            {{ $payments->links() }}
        </div>
    @endif
@endsection
