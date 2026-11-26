{{-- Page: one booking with its price breakdown, payments and actions --}}
@extends('layouts.app')

@section('title', 'Booking ' . $booking->booking_number)

@section('content')
    @php
        $paid = $booking->paidAmount();
        $remaining = $booking->remainingAmount();
    @endphp

    <div class="row g-3">
        {{-- Left column: what was booked --}}
        <div class="col-lg-7">
            <div class="card shadow-sm border-0 mb-3">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <h2 class="h5 mb-0">Booking details</h2>
                        <x-status-badge :label="$booking->status->label()" :color="$booking->status->color()" />
                    </div>

                    <dl class="row mb-0">
                        <dt class="col-sm-4">Customer</dt>
                        <dd class="col-sm-8">{{ $booking->customer->full_name }} <span
                                class="text-muted">({{ $booking->customer->phone }})</span></dd>

                        <dt class="col-sm-4">Trip</dt>
                        <dd class="col-sm-8">{{ $booking->trip->code }} - {{ $booking->trip->destination->name }}</dd>

                        <dt class="col-sm-4">Departs from</dt>
                        <dd class="col-sm-8">{{ $booking->trip->departureCenter->name }}</dd>

                        <dt class="col-sm-4">Dates</dt>
                        <dd class="col-sm-8">{{ $booking->trip->start_date->format('d M Y') }} &ndash;
                            {{ $booking->trip->end_date->format('d M Y') }}</dd>

                        <dt class="col-sm-4">Seats</dt>
                        <dd class="col-sm-8">{{ $booking->seats }}</dd>

                        <dt class="col-sm-4">Services</dt>
                        <dd class="col-sm-8">
                            {{ $booking->transport_type->label() }},
                            {{ $booking->room_type->label() }}{{ $booking->with_breakfast ? ', Breakfast' : '' }}
                        </dd>

                        <dt class="col-sm-4">Booked by</dt>
                        <dd class="col-sm-8">{{ $booking->creator->name }},
                            {{ $booking->created_at->format('d M Y H:i') }}</dd>

                        @if ($booking->confirmed_at)
                            <dt class="col-sm-4">Confirmed</dt>
                            <dd class="col-sm-8">{{ $booking->confirmed_at->format('d M Y H:i') }}</dd>
                        @endif

                        @if ($booking->cancelled_at)
                            <dt class="col-sm-4">Cancelled</dt>
                            <dd class="col-sm-8">{{ $booking->cancelled_at->format('d M Y H:i') }}</dd>
                        @endif

                        @if ($booking->notes)
                            <dt class="col-sm-4">Notes</dt>
                            <dd class="col-sm-8">{{ $booking->notes }}</dd>
                        @endif
                    </dl>
                </div>
            </div>

            {{-- Payments received on this booking --}}
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <h2 class="h5 mb-3">Payments</h2>

                    @if ($booking->payments->isEmpty())
                        <p class="text-muted mb-0">No payments recorded yet.</p>
                    @else
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Receipt</th>
                                        <th>Date</th>
                                        <th>Method</th>
                                        <th>Received by</th>
                                        <th class="text-end">Amount</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($booking->payments->sortBy('paid_at') as $payment)
                                        <tr>
                                            <td>{{ $payment->receipt_number }}</td>
                                            <td>{{ $payment->paid_at->format('d M Y H:i') }}</td>
                                            <td>{{ $payment->method->label() }}</td>
                                            <td>{{ $payment->receiver->name }}</td>
                                            <td class="text-end">{{ number_format($payment->amount, 2) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Right column: money and actions --}}
        <div class="col-lg-5">
            <div class="card shadow-sm border-0 mb-3">
                <div class="card-body">
                    <h2 class="h5 mb-3">Price summary</h2>

                    <dl class="row mb-0">
                        <dt class="col-7 fw-normal">Seats ({{ $booking->seats }})</dt>
                        <dd class="col-5 text-end">{{ number_format($booking->trip_price, 2) }}</dd>

                        <dt class="col-7 fw-normal">Extra services</dt>
                        <dd class="col-5 text-end">{{ number_format($booking->extras_price, 2) }}</dd>

                        <dt class="col-7 border-top pt-2">Total</dt>
                        <dd class="col-5 text-end border-top pt-2 fw-semibold">
                            {{ number_format($booking->total_amount, 2) }}</dd>

                        <dt class="col-7 fw-normal">Paid</dt>
                        <dd class="col-5 text-end text-success">{{ number_format($paid, 2) }}</dd>

                        <dt class="col-7">Remaining</dt>
                        <dd class="col-5 text-end fw-semibold">{{ number_format($remaining, 2) }}</dd>
                    </dl>
                </div>
            </div>

            {{-- Record a payment: only on pending bookings, only for users allowed to --}}
            @if ($booking->status === App\Enums\BookingStatus::Pending)
                @can('create', App\Models\Payment::class)
                    <div class="card shadow-sm border-0 mb-3">
                        <div class="card-body">
                            <h2 class="h5 mb-3">Record a payment</h2>

                            <form method="POST" action="{{ route('bookings.payments.store', $booking) }}" novalidate>
                                @csrf

                                <x-form.input name="amount" label="Amount" type="number" step="0.01" min="0.01"
                                    :max="$remaining" :value="$remaining" required />
                                <x-form.select name="method" label="Method" :options="$paymentMethods" />
                                <x-form.input name="paid_at" label="Paid at" type="datetime-local" :value="now()->format('Y-m-d\TH:i')"
                                    :max="now()->format('Y-m-d\TH:i')" />
                                <x-form.textarea name="notes" label="Notes" rows="2" />

                                <button type="submit" class="btn btn-success w-100">Record payment</button>
                            </form>
                        </div>
                    </div>
                @endcan
            @endif

            {{-- Commission: managers and admins only, never shown to customers --}}
            @if (
                $booking->commission &&
                    auth()->user()->hasAnyPermission(['view commissions']))
                <div class="card shadow-sm border-0 mb-3">
                    <div class="card-body">
                        <h2 class="h5 mb-2">Commission</h2>
                        <p class="mb-0">
                            {{ $booking->creator->name }} earned
                            <strong>{{ number_format($booking->commission->total_commission, 2) }}</strong>
                            <span class="text-muted small">
                                ({{ $booking->commission->trip_rate }}% of seats, {{ $booking->commission->extras_rate }}%
                                of extras)
                            </span>
                        </p>
                    </div>
                </div>
            @endif

            {{-- Customer evaluation (staff only) --}}
            @include('bookings._evaluation')

            @can('cancel', $booking)
                <form method="POST" action="{{ route('bookings.cancel', $booking) }}"
                    onsubmit="return confirm('Cancel this booking? Its seats will be released.')">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger w-100">Cancel booking</button>
                </form>
            @endcan

            <a href="{{ route('bookings.index') }}" class="btn btn-link mt-2 px-0">&larr; Back to bookings</a>
        </div>
    </div>
@endsection
