{{--
    Shared form used by both the add and edit staff pages.

    Expected variables:
      $user        - a User model (empty for create, loaded for edit)
      $roles       - [value => label] of the staff roles
      $action      - URL the form is submitted to
      $submitLabel - text of the submit button
--}}
<form method="POST" action="{{ $action }}" novalidate>
    @csrf

    {{-- Browsers only submit GET/POST, so Laravel fakes PUT through a hidden field --}}
    @if ($user->exists)
        @method('PUT')
    @endif

    <div class="row">
        <div class="col-md-6">
            <x-form.input name="name" label="Full name" :value="$user->name" required autofocus />
        </div>
        <div class="col-md-6">
            <x-form.input name="email" label="Email" type="email" :value="$user->email" required />
        </div>
        <div class="col-md-6">
            <x-form.input name="phone" label="Phone" type="tel" :value="$user->phone" />
        </div>
        <div class="col-md-6">
            <x-form.select name="role" label="Role" :options="['' => 'Select a role'] + $roles" :selected="$user->roles->first()?->name" />
        </div>
    </div>

    <x-form.checkbox name="is_active" label="Active (can sign in)" :checked="$user->exists ? $user->is_active : true" />

    @if ($user->is(auth()->user()))
        <div class="alert alert-light border small">
            This is your own account: your role and status cannot be changed here.
        </div>
    @endif

    <div class="row">
        <div class="col-md-6">
            <x-form.input name="password" label="Password" type="password" autocomplete="new-password"
                :hint="$user->exists ? 'Leave blank to keep the current password.' : null" />
        </div>
        <div class="col-md-6">
            <x-form.input name="password_confirmation" label="Confirm password" type="password"
                autocomplete="new-password" />
        </div>
    </div>

    <div class="d-flex gap-2 mt-2">
        <button type="submit" class="btn btn-primary">{{ $submitLabel }}</button>
        <a href="{{ route('users.index') }}" class="btn btn-outline-secondary">Cancel</a>
    </div>
</form>
