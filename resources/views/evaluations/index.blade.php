{{-- Page: evaluation results (managers and admins) --}}
@extends('layouts.app')

@section('title', 'Evaluations')

@section('content')
    <div class="row g-3 mb-3">
        <div class="col-sm-4 col-xl-3"><x-stat-card label="Links sent" :value="$sent" /></div>
        <div class="col-sm-4 col-xl-3"><x-stat-card label="Answered" :value="$submitted" /></div>
        <div class="col-sm-4 col-xl-3">
            <x-stat-card label="Average rating" :value="$average ? number_format($average, 1) . ' / 5' : '-'" />
        </div>
    </div>

    @if ($evaluations->isEmpty())
        <x-empty-state message="No evaluations yet. Generate a link from a finished, confirmed booking." />
    @else
        <div class="card shadow-sm border-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Booking</th>
                            <th>Customer</th>
                            <th>Trip</th>
                            <th>Sent</th>
                            <th>Status</th>
                            <th>Comment</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($evaluations as $evaluation)
                            <tr>
                                <td><a href="{{ route('bookings.show', $evaluation->booking) }}">{{ $evaluation->booking->booking_number }}</a></td>
                                <td>{{ $evaluation->booking->customer->full_name }}</td>
                                <td>{{ $evaluation->booking->trip->destination->name }}</td>
                                <td class="text-nowrap">{{ $evaluation->sent_at->format('d M Y') }}</td>
                                <td>
                                    @if ($evaluation->isSubmitted())
                                        <x-status-badge :label="$evaluation->rating . ' / 5'" color="success" />
                                    @else
                                        <x-status-badge label="Waiting" color="secondary" />
                                    @endif
                                </td>
                                <td>{{ str($evaluation->comment)->limit(60) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-3">
            {{ $evaluations->links() }}
        </div>
    @endif
@endsection
