{{--
    Dropdown field: label + select + validation error.

    Props:
      name     - field name (also used as the id)
      label    - text shown above the field
      options  - array of [value => displayed text]
      selected - value that should be pre-selected
--}}
@props(['name', 'label', 'options', 'selected' => null])

<div class="mb-3">
    <label for="{{ $name }}" class="form-label">{{ $label }}</label>
    <select id="{{ $name }}" name="{{ $name }}"
        {{ $attributes->class(['form-select', 'is-invalid' => $errors->has($name)]) }}>
        @foreach ($options as $value => $text)
            {{-- Cast both sides to string: the form sends "1" while the database holds 1 --}}
            <option value="{{ $value }}" @selected((string) old($name, $selected) === (string) $value)>
                {{ $text }}
            </option>
        @endforeach
    </select>
    @error($name)
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>
