{{-- Page: new booking. The total is calculated by the system when the form is saved. --}}
@extends('layouts.app')

@section('title', 'New booking')

@section('content')
    <div class="row">
        <div class="col-xl-9">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <form method="POST" action="{{ route('bookings.store') }}" novalidate>
                        @csrf

                        @include('bookings._fields')

                        <x-form.textarea name="notes" label="Notes" />

                        <div class="alert alert-light border small">
                            The total price is calculated from the trip prices when you save.
                            Seats are reserved immediately, and the booking is confirmed automatically once it is fully
                            paid.
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">Create booking</button>
                            <a href="{{ route('bookings.index') }}" class="btn btn-outline-secondary">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
