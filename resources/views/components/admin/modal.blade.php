@props([
    'id',
    'title',
    'size' => 'lg',
    'formId' => null,
    'submitLabel' => 'Simpan',
])

@php
    $dialogClass = $size === 'lg' ? 'modal-lg' : '';
@endphp

<div class="modal fade" id="{{ $id }}" tabindex="-1" aria-labelledby="{{ $id }}Label" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable {{ $dialogClass }}">
        <div class="modal-content admin-modal-content">
            <div class="modal-header admin-modal-header">
                <h5 class="modal-title fw-semibold" id="{{ $id }}Label" style="font-size: 0.95rem; color: var(--admin-text);">{{ $title }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>

            <div class="modal-body admin-modal-body">
                {{ $slot }}
            </div>

            <div class="modal-footer admin-modal-footer d-flex justify-content-end gap-2">
                @isset($footer)
                    {{ $footer }}
                @else
                    <button type="button" class="btn-admin-secondary" data-bs-dismiss="modal">
                        <i class="bi bi-x-lg"></i>
                        <span>Batal</span>
                    </button>
                    <button type="submit" @if($formId) form="{{ $formId }}" @endif class="btn-admin-primary">
                        <i class="bi bi-check2"></i>
                        <span>{{ $submitLabel }}</span>
                    </button>
                @endisset
            </div>
        </div>
    </div>
</div>
