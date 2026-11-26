{{-- Page: add a new destination --}}
@extends('layouts.app')

@section('title', 'Add destination')

@section('content')
    <div class="row">
        <div class="col-lg-8">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    @include('destinations._form', [
                        'action' => route('destinations.store'),
                        'submitLabel' => 'Save destination',
                    ])
                </div>
            </div>
        </div>
    </div>
@endsection
