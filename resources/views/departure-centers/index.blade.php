{{-- Page: list of departure centers with edit/delete actions --}}
@extends('layouts.app')

@section('title', 'Departure centers')

@section('content')
    @can('create', App\Models\DepartureCenter::class)
        <div class="d-flex justify-content-end mb-3">
            <a href="{{ route('departure-centers.create') }}" class="btn btn-primary">Add departure center</a>
        </div>
    @endcan

    @if ($departureCenters->isEmpty())
        <x-empty-state message="No departure centers yet." />
    @else
        <div class="card shadow-sm border-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Name</th>
                            <th>City</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($departureCenters as $departureCenter)
                            <tr>
                                <td>{{ $departureCenter->name }}</td>
                                <td>{{ $departureCenter->city }}</td>
                                <td>
                                    <x-status-badge :label="$departureCenter->is_active ? 'Active' : 'Inactive'" :color="$departureCenter->is_active ? 'success' : 'secondary'" />
                                </td>
                                {{-- Row actions: each button is shown only if the policy allows it --}}
                                <td class="text-end">
                                    @can('update', $departureCenter)
                                        <a href="{{ route('departure-centers.edit', $departureCenter) }}"
                                            class="btn btn-sm btn-outline-primary">Edit</a>
                                    @endcan

                                    @can('delete', $departureCenter)
                                        <form method="POST" action="{{ route('departure-centers.destroy', $departureCenter) }}"
                                            class="d-inline" onsubmit="return confirm('Delete this departure center?')">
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
            {{ $departureCenters->links() }}
        </div>
    @endif
@endsection
