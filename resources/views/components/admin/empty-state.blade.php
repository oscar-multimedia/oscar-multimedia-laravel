@props([
    'icon' => 'bi-inbox',
    'title' => 'Belum ada data',
    'description' => null,
    'colspan' => null,
])

@if($colspan)
    <tr>
        <td colspan="{{ $colspan }}" class="py-5 text-center">
            <div class="d-inline-flex flex-column align-items-center" style="max-width: 340px;">
                <i class="bi {{ $icon }} fs-3 mb-2" style="color: var(--admin-subtle);"></i>
                <div class="fw-semibold mb-1" style="color: var(--admin-text);">{{ $title }}</div>
                @if($description)
                    <div class="small mb-2" style="color: var(--admin-muted);">{{ $description }}</div>
                @endif
                @isset($action)
                    <div class="mt-2">{{ $action }}</div>
                @endisset
            </div>
        </td>
    </tr>
@else
    <div class="py-4 px-3 text-center">
        <i class="bi {{ $icon }} fs-3 mb-2 d-block" style="color: var(--admin-subtle);"></i>
        <div class="fw-semibold mb-1" style="font-size: 0.85rem; color: var(--admin-text);">{{ $title }}</div>
        @if($description)
            <div style="font-size: 0.78rem; color: var(--admin-muted);">{{ $description }}</div>
        @endif
        @isset($action)
            <div class="mt-2">{{ $action }}</div>
        @endisset
    </div>
@endif
