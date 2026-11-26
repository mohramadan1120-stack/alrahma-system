{{-- Page: add a new departure center --}}
@extends('layouts.app')

@section('title', 'Add departure center')

@section('content')
    <div class="row">
        <div class="col-lg-8">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    @include('departure-centers._form', [
                        'action' => route('departure-centers.store'),
                        'submitLabel' => 'Save center',
                    ])
                </div>
            </div>
        </div>
    </div>
@endsection
