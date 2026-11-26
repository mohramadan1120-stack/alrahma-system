@props(['label', 'value'])

<div class="card shadow-sm border-0 h-100">
    <div class="card-body">
        <div class="text-muted small text-uppercase">{{ $label }}</div>
        <div class="fs-3 fw-semibold">{{ $value }}</div>
    </div>
</div>
