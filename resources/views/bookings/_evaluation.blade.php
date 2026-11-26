{{--
    Evaluation box of a booking page: staff generate the customer's link here.
    Shown only to users who may send or read evaluations, and only for confirmed bookings.
--}}
@if (
    $booking->status === App\Enums\BookingStatus::Confirmed &&
        auth()->user()->hasAnyPermission(['view evaluations', 'send evaluations']))
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-body">
            <h2 class="h5 mb-2">Customer evaluation</h2>

            @if ($booking->evaluation)
                @if ($booking->evaluation->isSubmitted())
                    <p class="mb-1"><strong>{{ $booking->evaluation->rating }} / 5</strong></p>
                    @if ($booking->evaluation->comment)
                        <p class="text-muted mb-0">{{ $booking->evaluation->comment }}</p>
                    @endif
                @else
                    <p class="text-muted small mb-1">Waiting for the customer. Share this link with them:</p>
                    <input type="text" class="form-control form-control-sm" readonly
                        value="{{ $booking->evaluation->url() }}" onclick="this.select()">
                @endif
            @elseif ($booking->trip->end_date->lte(today()))
                @can('create', App\Models\Evaluation::class)
                    <form method="POST" action="{{ route('bookings.evaluation.store', $booking) }}">
                        @csrf
                        <button type="submit" class="btn btn-outline-primary w-100">Create evaluation link</button>
                    </form>
                @endcan
            @else
                <p class="text-muted small mb-0">Available after the trip ends
                    ({{ $booking->trip->end_date->format('d M Y') }}).</p>
            @endif
        </div>
    </div>
@endif
