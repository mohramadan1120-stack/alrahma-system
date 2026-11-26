<?php

namespace App\Http\Controllers;

use App\Http\Requests\SettingRequest;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * System settings (admin only). Currently the two commission rates.
 */
class SettingController extends Controller
{
    /** Show the settings form. */
    public function edit(): View
    {
        Gate::authorize('manage', Setting::class);

        return view('settings.edit', [
            'tripRate' => Setting::read('commission_trip_rate', '5'),
            'extrasRate' => Setting::read('commission_extras_rate', '10'),
        ]);
    }

    /** Save the settings (validated and authorized by the request). */
    public function update(SettingRequest $request): RedirectResponse
    {
        // Field names are the setting keys, so one loop saves them all
        foreach ($request->validated() as $key => $value) {
            Setting::write($key, (string) $value);
        }

        return redirect()
            ->route('settings.index')
            ->with('success', 'Settings saved. New rates apply to bookings confirmed from now on.');
    }
}
