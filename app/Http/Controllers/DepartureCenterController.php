<?php

namespace App\Http\Controllers;

use App\Http\Requests\DepartureCenterRequest;
use App\Models\DepartureCenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;


class DepartureCenterController extends Controller
{
    //  List centers, 10 per page, sorted by name.
    public function index(): View
    {
        Gate::authorize('viewAny', DepartureCenter::class);

        $departureCenters = DepartureCenter::orderBy('name')->paginate(10);

        return view('departure-centers.index', compact('departureCenters'));
    }

    /** Show the empty form with sensible defaults. */
    public function create(): View
    {
        Gate::authorize('create', DepartureCenter::class);

        // Unsaved model: lets the shared form read values the same way as in edit
        $departureCenter = new DepartureCenter(['is_active' => true]);

        return view('departure-centers.create', compact('departureCenter'));
    }

    //  Save a new center (data already validated and authorized by the request).
    public function store(DepartureCenterRequest $request): RedirectResponse
    {
        DepartureCenter::create($request->validated());

        // Redirect after POST so a browser refresh cannot resubmit the form
        return redirect()
            ->route('departure-centers.index')
            ->with('success', 'Departure center created successfully.');
    }

    //  Show the form filled with the center's current values.
    public function edit(DepartureCenter $departureCenter): View
    {
        Gate::authorize('update', $departureCenter);

        return view('departure-centers.edit', compact('departureCenter'));
    }

    //  Save changes (validated and authorized by the request).
    public function update(DepartureCenterRequest $request, DepartureCenter $departureCenter): RedirectResponse
    {
        $departureCenter->update($request->validated());

        return redirect()
            ->route('departure-centers.index')
            ->with('success', 'Departure center updated successfully.');
    }

    //  Delete a center, unless trips already depart from it.
    public function destroy(DepartureCenter $departureCenter): RedirectResponse
    {
        Gate::authorize('delete', $departureCenter);

        // Business rule: history must be kept, so a used center can only be deactivated
        if ($departureCenter->trips()->exists()) {
            return back()->with('error', 'This center has trips and cannot be deleted. Deactivate it instead.');
        }

        $departureCenter->delete();

        return redirect()
            ->route('departure-centers.index')
            ->with('success', 'Departure center deleted successfully.');
    }
}
