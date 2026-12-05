@props([
    'title' => null,
    'subtitle' => null,
    'noPadding' => false,
])

<div {{ $attributes->merge(['class' => 'admin-card']) }}>
    @if($title || isset($headerActions))
        <div class="admin-card-header">
            <div>
                @if($title)
                    <h2 class="mb-0 fw-semibold" style="font-size: 0.9rem; color: var(--admin-text);">{{ $title }}</h2>
                @endif
                @if($subtitle)
                    <div style="font-size: 0.75rem; color: var(--admin-muted);">{{ $subtitle }}</div>
                @endif
            </div>
            @isset($headerActions)
                <div class="d-flex align-items-center gap-2">
                    {{ $headerActions }}
                </div>
            @endisset
        </div>
    @endif

    <div class="{{ $noPadding ? '' : 'p-3 p-md-4' }}">
        {{ $slot }}
    </div>
</div>
