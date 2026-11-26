{{--
    Shared form used by both the add and edit customer pages.

    Expected variables:
      $customer    - a Customer model (empty for create, loaded for edit)
      $action      - URL the form is submitted to
      $submitLabel - text of the submit button
--}}
<form method="POST" action="{{ $action }}" novalidate>
    @csrf

    {{-- Browsers only submit GET/POST, so Laravel fakes PUT through a hidden field --}}
    @if ($customer->exists)
        @method('PUT')
    @endif

    <div class="row">
        <div class="col-md-6">
            <x-form.input name="full_name" label="Full name" :value="$customer->full_name" required autofocus />
        </div>
        <div class="col-md-6">
            <x-form.input name="phone" label="Phone" type="tel" :value="$customer->phone" required />
        </div>
        <div class="col-md-6">
            {{-- A customer with a login account keeps the account's email: shown but locked --}}
            <x-form.input
                name="email"
                label="Email"
                type="email"
                :value="$customer->email"
                :disabled="$customer->user_id !== null"
                :hint="$customer->user_id ? 'Managed by the customer\'s login account.' : null"
            />
        </div>
        <div class="col-md-6">
            <x-form.input name="address" label="Address" :value="$customer->address" />
        </div>
    </div>

    {{-- The login account can only be created together with a NEW customer --}}
    @unless ($customer->exists)
        <hr>
        <h2 class="h6 text-uppercase text-muted mb-1">Login account (optional)</h2>
        <p class="text-muted small">
            Tick the box to let this customer sign in and see their own bookings.
            The email above and a password are then required.
        </p>

        <x-form.checkbox name="create_account" label="Create a login account for this customer" />

        <div class="row">
            <div class="col-md-6">
                <x-form.input name="password" label="Password" type="password" autocomplete="new-password" />
            </div>
            <div class="col-md-6">
                <x-form.input name="password_confirmation" label="Confirm password" type="password" autocomplete="new-password" />
            </div>
        </div>
    @endunless

    <div class="d-flex gap-2 mt-2">
        <button type="submit" class="btn btn-primary">{{ $submitLabel }}</button>
        <a href="{{ route('customers.index') }}" class="btn btn-outline-secondary">Cancel</a>
    </div>
</form>