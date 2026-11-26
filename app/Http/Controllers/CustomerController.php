<?php

namespace App\Http\Controllers;

use App\Http\Requests\CustomerRequest;
use App\Models\Customer;
use App\Services\CustomerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * CRUD for customers, with search.
 *
 * The controller only receives requests and answers; the business rules
 * live in CustomerService, validation in CustomerRequest, permissions in CustomerPolicy.
 */
class CustomerController extends Controller
{
    // Laravel injects the service automatically (constructor promotion). 
    public function __construct(private CustomerService $customers) {}

    // List customers, filtered by the optional ?q= search term. 
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Customer::class);

        $customers = Customer::search($request->query('q'))
            // adds a bookings_count attribute without loading the bookings themselves
            ->withCount('bookings')
            ->orderBy('full_name')
            ->paginate(10)
            // keeps ?q=... in the pagination links, otherwise page 2 would lose the search
            ->withQueryString();

        return view('customers.index', compact('customers'));
    }

    // Show the empty form. 
    public function create(): View
    {
        Gate::authorize('create', Customer::class);

        return view('customers.create', ['customer' => new Customer()]);
    }

    // Add a customer (validated and authorized by the request). 
    public function store(CustomerRequest $request): RedirectResponse
    {
        $this->customers->create($request->validated());

        return redirect()
            ->route('customers.index')
            ->with('success', 'Customer added successfully.');
    }

    // Show the form filled with the customer's current values. 
    public function edit(Customer $customer): View
    {
        Gate::authorize('update', $customer);

        return view('customers.edit', compact('customer'));
    }

    // Save changes (validated and authorized by the request). 
    public function update(CustomerRequest $request, Customer $customer): RedirectResponse
    {
        $this->customers->update($customer, $request->validated());

        return redirect()
            ->route('customers.index')
            ->with('success', 'Customer updated successfully.');
    }

    // Delete a customer, unless they already have bookings. 
    public function destroy(Customer $customer): RedirectResponse
    {
        Gate::authorize('delete', $customer);

        // Business rule: bookings and payments are financial history and must be kept
        if ($customer->bookings()->exists()) {
            return back()->with('error', 'This customer has bookings and cannot be deleted.');
        }

        $this->customers->delete($customer);

        return redirect()
            ->route('customers.index')
            ->with('success', 'Customer deleted successfully.');
    }
}
