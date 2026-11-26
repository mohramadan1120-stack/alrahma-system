{{--
    Multi-line text field: label + textarea + validation error.

    Props:
      name  - field name (also used as the id)
      label - text shown above the field
      value - existing value, used when editing a record
      rows  - visible height in lines (default: 3)
--}}
@props(['name', 'label', 'value' => null, 'rows' => 3])

<div class="mb-3">
    <label for="{{ $name }}" class="form-label">{{ $label }}</label>
    {{-- Kept on one line: whitespace inside a textarea becomes part of its value --}}
    <textarea id="{{ $name }}" name="{{ $name }}" rows="{{ $rows }}"
        {{ $attributes->class(['form-control', 'is-invalid' => $errors->has($name)]) }}>{{ old($name, $value) }}</textarea>
    @error($name)
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>
