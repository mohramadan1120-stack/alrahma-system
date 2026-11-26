<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Trip;
use App\Models\User;
use Illuminate\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        $stats = $user->hasRole('customer')
            ? $this->customerStats($user)
            : $this->staffStats();

        return view('dashboard', compact('stats'));
    }

    private function staffStats(): array
    {
        return [
            ['label' => 'Open trips',       'value' => Trip::where('status', 'open')->count()],
            ['label' => 'Pending bookings', 'value' => Booking::where('status', 'pending')->count()],
            ['label' => 'Customers',        'value' => Customer::count()],
            ['label' => 'Total payments',   'value' => number_format(Payment::sum('amount'), 2)],
        ];
    }

    /** Figures for a customer: their own bookings and what they still owe. */
    private function customerStats(User $user): array
    {
        $customer = $user->customer;

        return [
            ['label' => 'My bookings', 'value' => $customer?->bookings()->count() ?? 0],
            ['label' => 'My balance', 'value' => number_format($customer?->balance() ?? 0, 2)],
        ];
    }
}
