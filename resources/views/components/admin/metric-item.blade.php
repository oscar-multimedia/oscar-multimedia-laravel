@props([
    'label',
    'value',
    'hint' => null,
    'tone' => 'default',
])

@php
    $valueColor = match($tone) {
        'success' => 'var(--admin-success-text)',
        'warning' => 'var(--admin-gold-text)',
        'danger' => 'var(--admin-danger-text)',
        default => 'var(--admin-text)',
    };
    $hintColor = match($tone) {
        'success' => 'var(--admin-success-text)',
        'danger' => 'var(--admin-danger-text)',
        default => 'var(--admin-muted)',
    };
@endphp

<div {{ $attributes->merge(['class' => 'admin-metric-item']) }}>
    <div style="font-size: 0.78rem; font-weight: 500; color: var(--admin-muted);">{{ $label }}</div>
    <div class="tabular-nums fw-semibold mt-1" style="font-size: 1.45rem; line-height: 1.2; color: {{ $valueColor }};">{{ $value }}</div>
    @if($hint)
        <div class="mt-1" style="font-size: 0.75rem; color: {{ $hintColor }};">{{ $hint }}</div>
    @endif
</div>
