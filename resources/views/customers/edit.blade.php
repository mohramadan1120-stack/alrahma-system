{{-- Page: edit an existing customer --}}
@extends('layouts.app')

@section('title', 'Edit customer')

@section('content')
    <div class="row">
        <div class="col-xl-9">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <p class="text-muted">
                        Login account:
                        <x-status-badge
                            :label="$customer->user_id ? 'Has account' : 'No account'"
                            :color="$customer->user_id ? 'success' : 'secondary'"
                            class="ms-1"
                        />
                    </p>

                    @include('customers._form', [
                        'action' => route('customers.update', $customer),
                        'submitLabel' => 'Update customer',
                    ])
                </div>
            </div>
        </div>
    </div>
@endsection