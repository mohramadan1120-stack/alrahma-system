{{--
    Shared form used by both the create and edit pages.

    Expected variables:
      $destination - a Destination model (empty for create, loaded for edit)
      $action      - URL the form is submitted to
      $submitLabel - text of the submit button
--}}
<form method="POST" action="{{ $action }}" novalidate>
    @csrf

    {{-- Browsers only submit GET/POST, so Laravel fakes PUT through a hidden field --}}
    @if ($destination->exists)
        @method('PUT')
    @endif

    <x-form.input name="name" label="Name (English)" :value="$destination->name" required autofocus />

    <x-form.input name="name_ar" label="Name (Arabic)" :value="$destination->name_ar" dir="rtl" required />

    <x-form.select name="duration_weeks" label="Duration" :options="[1 => '1 week', 2 => '2 weeks']" :selected="$destination->duration_weeks" />

    <x-form.textarea name="description" label="Description" :value="$destination->description" />

    <x-form.checkbox name="is_active" label="Active" :checked="$destination->is_active" />

    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary">{{ $submitLabel }}</button>
        <a href="{{ route('destinations.index') }}" class="btn btn-outline-secondary">Cancel</a>
    </div>
</form>
