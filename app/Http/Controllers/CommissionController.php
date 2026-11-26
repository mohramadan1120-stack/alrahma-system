<?php

namespace App\Http\Controllers;

use App\Models\Commission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Commissions: read-only list (they are created automatically when a booking is confirmed).
 */
class CommissionController extends Controller
{
    /** List the commissions visible to the user, with their grand total. */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Commission::class);

        $query = Commission::visibleTo($request->user());

        // clone: the total must not be affected by the pagination applied below
        $total = (clone $query)->sum('total_commission');

        $commissions = $query
            ->with(['booking.trip', 'employee'])
            ->latest()
            ->paginate(10);

        return view('commissions.index', compact('commissions', 'total'));
    }
}
