{{--
    Colored status pill.

    Props:
      label - text shown inside the pill
      color - Bootstrap color name: success, warning, secondary, danger...
--}}
@props(['label', 'color' => 'secondary'])

<span {{ $attributes->class(['badge', 'text-bg-' . $color]) }}>{{ $label }}</span>
