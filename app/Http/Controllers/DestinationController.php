<?php

namespace App\Http\Controllers;

use App\Http\Requests\DestinationRequest;
use App\Models\Destination;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DestinationController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', Destination::class);

        $destinations = Destination::orderBy('name')->paginate(10);

        return view('destinations.index', compact('destinations'));
    }

    public function create(): View
    {
        Gate::authorize('create', Destination::class);

        $destination = new Destination(['duration_weeks' => 1, 'is_active' => true]);

        return view('destinations.create', compact('destination'));
    }

    public function store(DestinationRequest $request): RedirectResponse
    {
        Destination::create($request->validated());

        return redirect()
            ->route('destinations.index')
            ->with('success', 'Destination created successfully.');
    }

    public function edit(Destination $destination): View
    {
        Gate::authorize('update', $destination);

        return view('destinations.edit', compact('destination'));
    }

    public function update(DestinationRequest $request, Destination $destination): RedirectResponse
    {
        $destination->update($request->validated());

        return redirect()
            ->route('destinations.index')
            ->with('success', 'Destination updated successfully.');
    }

    public function destroy(Destination $destination): RedirectResponse
    {
        Gate::authorize('delete', $destination);

        if ($destination->trips()->exists()) {
            return back()->with('error', 'This destination has trips and cannot be deleted. Deactivate it instead.');
        }

        $destination->delete();

        return redirect()
            ->route('destinations.index')
            ->with('success', 'Destination deleted successfully.');
    }
}
