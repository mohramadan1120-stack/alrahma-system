{{-- Page: new quote. Gives the customer a price without reserving any seat. --}}
@extends('layouts.app')

@section('title', 'New quote')

@section('content')
    <div class="row">
        <div class="col-xl-9">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <form method="POST" action="{{ route('quotes.store') }}" novalidate>
                        @csrf

                        @include('bookings._fields')

                        <div class="alert alert-light border small">
                            A quote reserves nothing. It is valid for {{ App\Services\QuoteService::VALIDITY_DAYS }} days
                            and becomes a booking at the trip prices of the day it is converted.
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">Calculate and save quote</button>
                            <a href="{{ route('quotes.index') }}" class="btn btn-outline-secondary">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
