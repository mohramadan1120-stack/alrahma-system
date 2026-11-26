{{-- Page: edit a staff account --}}
@extends('layouts.app')

@section('title', 'Edit user')

@section('content')
    <div class="row">
        <div class="col-xl-9">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    @include('users._form', [
                        'action' => route('users.update', $user),
                        'submitLabel' => 'Update user',
                    ])
                </div>
            </div>
        </div>
    </div>
@endsection
