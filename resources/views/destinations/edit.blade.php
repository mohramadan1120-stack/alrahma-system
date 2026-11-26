{{-- Page: edit an existing destination --}}
@extends('layouts.app')

@section('title', 'Edit destination')

@section('content')
    <div class="row">
        <div class="col-lg-8">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    @include('destinations._form', [
                        'action' => route('destinations.update', $destination),
                        'submitLabel' => 'Update destination',
                    ])
                </div>
            </div>
        </div>
    </div>
@endsection
