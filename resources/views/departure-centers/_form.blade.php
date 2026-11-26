{{--
    Shared form used by both the create and edit pages.

    Expected variables:
      $departureCenter - a DepartureCenter model (empty for create, loaded for edit)
      $action          - URL the form is submitted to
      $submitLabel     - text of the submit button
--}}
<form method="POST" action="{{ $action }}" novalidate>
    @csrf

     {{-- Browsers only submit GET/POST, so Laravel fakes PUT through a hidden field --}}
    @if ($departureCenter->exists)
        @method('PUT')
    @endif

    <x-form.input name="name" label="Center name" :value="$departureCenter->name" required autofocus />

    <x-form.input name="city" label="City" :value="$departureCenter->city" required />

    <x-form.checkbox name="is_active" label="Active" :checked="$departureCenter->is_active" />

    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary">{{ $submitLabel }}</button>
        <a href="{{ route('departure-centers.index') }}" class="btn btn-outline-secondary">Cancel</a>
    </div>
</form>
