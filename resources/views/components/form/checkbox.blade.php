{{--
    Checkbox field: checkbox + label.

    Props:
      name    - field name (also used as the id)
      label   - text shown next to the box
      checked - default state, used when no form was submitted yet
--}}
@props(['name', 'label', 'checked' => false])

<div class="form-check mb-3">
    {{--
        old() returns the previously submitted data (an array) only after a failed validation.
        In that case the submitted state wins; otherwise the default applies.
    --}}
    <input class="form-check-input" type="checkbox" id="{{ $name }}" name="{{ $name }}" value="1"
        @checked(old() ? old($name) : $checked) {{ $attributes }}>
    <label class="form-check-label" for="{{ $name }}">{{ $label }}</label>
</div>
