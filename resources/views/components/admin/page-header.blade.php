@props([
    'title',
    'subtitle' => null,
    'backUrl' => null,
    'wrapAt' => 'md',
])

@php
    $rowClass = match ($wrapAt) {
        'xl' => 'flex-xl-row align-items-xl-end',
        'lg' => 'flex-lg-row align-items-lg-end',
        'sm' => 'flex-sm-row align-items-sm-end',
        default => 'flex-md-row align-items-md-end',
    };
    $actionsWidthClass = match ($wrapAt) {
        'xl' => 'w-100 w-xl-auto',
        'lg' => 'w-100 w-lg-auto',
        'sm' => 'w-100 w-sm-auto',
        default => 'w-100 w-md-auto',
    };
@endphp

<div {{ $attributes->merge(['class' => "d-flex flex-column {$rowClass} justify-content-between gap-3 mb-4"]) }}>
    <div class="min-w-0">
        @if($backUrl)
            <div class="mb-1">
                <a href="{{ $backUrl }}" class="text-decoration-none small fw-medium d-inline-flex align-items-center gap-1" style="color: var(--admin-muted);">
                    <i class="bi bi-arrow-left"></i>
                    <span>Kembali</span>
                </a>
            </div>
        @endif
        <h1 class="h4 fw-semibold mb-0" style="color: var(--admin-text); letter-spacing: -0.015em;">{{ $title }}</h1>
        @if($subtitle)
            <p class="mb-0 mt-1" style="font-size: 0.8rem; color: var(--admin-muted);">{{ $subtitle }}</p>
        @endif
    </div>

    @isset($actions)
        <div class="d-flex flex-wrap align-items-center justify-content-between justify-content-md-end gap-2 flex-shrink-0 {{ $actionsWidthClass }}">
            {{ $actions }}
        </div>
    @endisset
</div>
