{{-- Page: system settings (admin only) --}}
@extends('layouts.app')

@section('title', 'Settings')

@section('content')
    <div class="row">
        <div class="col-lg-6">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <h2 class="h5 mb-3">Sales commission</h2>

                    <form method="POST" action="{{ route('settings.update') }}" novalidate>
                        @csrf
                        @method('PUT')

                        <x-form.input
                            name="commission_trip_rate"
                            label="Seats commission rate (%)"
                            type="number" step="0.01" min="0" max="100"
                            :value="$tripRate"
                            hint="Percentage of the seats price paid to the employee who made the booking."
                            required
                        />
                        <x-form.input
                            name="commission_extras_rate"
                            label="Extra services commission rate (%)"
                            type="number" step="0.01" min="0" max="100"
                            :value="$extrasRate"
                            hint="Percentage of the extra services price. Can differ from the seats rate."
                            required
                        />

                        <p class="text-muted small">Changes apply only to bookings confirmed from now on; existing commissions keep the rate they were created with.</p>

                        <button type="submit" class="btn btn-primary">Save settings</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
