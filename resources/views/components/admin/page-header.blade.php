@props([
    'title',
    'subtitle' => null,
    'backUrl' => null,
])

<div {{ $attributes->merge(['class' => 'd-flex flex-column flex-sm-row justify-content-between align-items-sm-end gap-3 mb-4']) }}>
    <div>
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
        <div class="d-flex flex-wrap align-items-center gap-2">
            {{ $actions }}
        </div>
    @endisset
</div>
