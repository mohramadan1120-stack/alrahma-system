{{-- Page: add a new customer --}}
@extends('layouts.app')

@section('title', 'Add customer')

@section('content')
    <div class="row">
        <div class="col-xl-9">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    @include('customers._form', [
                        'action' => route('customers.store'),
                        'submitLabel' => 'Save customer',
                    ])
                </div>
            </div>
        </div>
    </div>
@endsection
