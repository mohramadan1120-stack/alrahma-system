{{-- Page: customers list with search, account status, booking count and actions --}}
@extends('layouts.app')

@section('title', 'Customers')

@section('content')
    <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
        <x-search-bar :action="route('customers.index')" placeholder="Search by name, phone or email" />

        @can('create', App\Models\Customer::class)
            <a href="{{ route('customers.create') }}" class="btn btn-primary">Add customer</a>
        @endcan
    </div>

    @if ($customers->isEmpty())
        <x-empty-state :message="request('q') ? 'No customers match your search.' : 'No customers yet.'" />
    @else
        <div class="card shadow-sm border-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Name</th>
                            <th>Phone</th>
                            <th>Email</th>
                            <th>Account</th>
                            <th class="text-center">Bookings</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($customers as $customer)
                            <tr>
                                <td>{{ $customer->full_name }}</td>
                                <td>{{ $customer->phone }}</td>
                                <td>{{ $customer->email ?? '-' }}</td>
                                <td>
                                    <x-status-badge
                                        :label="$customer->user_id ? 'Has account' : 'No account'"
                                        :color="$customer->user_id ? 'success' : 'secondary'"
                                    />
                                </td>
                                {{-- bookings_count comes from withCount() in the controller --}}
                                <td class="text-center">{{ $customer->bookings_count }}</td>
                                {{-- Row actions: each button is shown only if the policy allows it --}}
                                <td class="text-end text-nowrap">
                                    @can('update', $customer)
                                        <a href="{{ route('customers.edit', $customer) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                    @endcan

                                    @can('delete', $customer)
                                        <form method="POST"
                                              action="{{ route('customers.destroy', $customer) }}"
                                              class="d-inline"
                                              onsubmit="return confirm('Delete this customer?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                        </form>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-3">
            {{ $customers->links() }}
        </div>
    @endif
@endsection