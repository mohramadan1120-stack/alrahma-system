@extends('layouts.app')

@section('title', 'Destinations')

@section('content')
    @can('create', App\Models\Destination::class)
        <div class="d-flex justify-content-end mb-3">
            <a href="{{ route('destinations.create') }}" class="btn btn-primary">Add destination</a>
        </div>
    @endcan

    @if ($destinations->isEmpty())
        <x-empty-state message="No destinations yet." />
    @else
        <div class="card shadow-sm border-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Name</th>
                            <th>Arabic name</th>
                            <th>Duration</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($destinations as $destination)
                            <tr>
                                <td>{{ $destination->name }}</td>
                                <td>{{ $destination->name_ar }}</td>
                                <td>{{ $destination->duration_weeks }}
                                    {{ str('week')->plural($destination->duration_weeks) }}</td>
                                <td>
                                    <x-status-badge :label="$destination->is_active ? 'Active' : 'Inactive'" :color="$destination->is_active ? 'success' : 'secondary'" />
                                </td>
                                {{-- Row actions: each button is shown only if the user's policy allows it --}}
                                <td class="text-end">
                                    @can('update', $destination)
                                        <a href="{{ route('destinations.edit', $destination) }}"
                                            class="btn btn-sm btn-outline-primary">Edit</a>
                                    @endcan

                                    @can('delete', $destination)
                                        <form method="POST" action="{{ route('destinations.destroy', $destination) }}"
                                            class="d-inline" onsubmit="return confirm('Delete this destination?')">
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
            {{ $destinations->links() }}
        </div>
    @endif
@endsection
