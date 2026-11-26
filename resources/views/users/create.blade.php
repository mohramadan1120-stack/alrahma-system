{{-- Page: add a staff account --}}
@extends('layouts.app')

@section('title', 'Add user')

@section('content')
    <div class="row">
        <div class="col-xl-9">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    @include('users._form', [
                        'action' => route('users.store'),
                        'submitLabel' => 'Create user',
                    ])
                </div>
            </div>
        </div>
    </div>
@endsection
