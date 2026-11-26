{{-- Page: edit an existing departure center --}}
@extends('layouts.app')

@section('title', 'Edit departure center')

@section('content')
    <div class="row">
        <div class="col-lg-8">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    @include('departure-centers._form', [
                        'action' => route('departure-centers.update', $departureCenter),
                        'submitLabel' => 'Update center',
                    ])
                </div>
            </div>
        </div>
    </div>
@endsection
