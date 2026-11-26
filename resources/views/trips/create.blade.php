{{-- Page: open a new trip --}}
@extends('layouts.app')

@section('title', 'Open a trip')

@section('content')
    <div class="row">
        <div class="col-xl-9">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    @include('trips._form', [
                        'action' => route('trips.store'),
                        'submitLabel' => 'Open trip',
                    ])
                </div>
            </div>
        </div>
    </div>
@endsection
