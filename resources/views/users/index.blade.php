{{-- Page: staff accounts list (admin only) --}}
@extends('layouts.app')

@section('title', 'Users')

@section('content')
    <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
        <x-search-bar :action="route('users.index')" placeholder="Search by name, email or phone" />

        @can('create', App\Models\User::class)
            <a href="{{ route('users.create') }}" class="btn btn-primary">Add user</a>
        @endcan
    </div>

    @if ($users->isEmpty())
        <x-empty-state :message="request('q') ? 'No users match your search.' : 'No users yet.'" />
    @else
        <div class="card shadow-sm border-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($users as $user)
                            <tr>
                                <td>{{ $user->name }}</td>
                                <td>{{ $user->email }}</td>
                                <td>{{ App\Enums\StaffRole::tryFrom($user->roles->first()?->name ?? '')?->label() }}</td>
                                <td>
                                    <x-status-badge :label="$user->is_active ? 'Active' : 'Inactive'" :color="$user->is_active ? 'success' : 'secondary'" />
                                </td>
                                <td class="text-end text-nowrap">
                                    @can('update', $user)
                                        <a href="{{ route('users.edit', $user) }}"
                                            class="btn btn-sm btn-outline-primary">Edit</a>
                                    @endcan

                                    @can('toggleActive', $user)
                                        <form method="POST" action="{{ route('users.toggle', $user) }}" class="d-inline"
                                            onsubmit="return confirm('{{ $user->is_active ? 'Deactivate' : 'Activate' }} this account?')">
                                            @csrf
                                            <button type="submit"
                                                class="btn btn-sm {{ $user->is_active ? 'btn-outline-danger' : 'btn-outline-success' }}">
                                                {{ $user->is_active ? 'Deactivate' : 'Activate' }}
                                            </button>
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
            {{ $users->links() }}
        </div>
    @endif
@endsection
