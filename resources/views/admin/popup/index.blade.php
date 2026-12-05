@extends('layouts.app')

@section('title', 'Manajemen Pop-up')

@section('content')
    <x-admin.page-header title="Manajemen Pop-up" subtitle="Banner pop-up informasi yang tampil di halaman depan pengunjung" />

    <div class="row g-4 mb-4">
        <div class="col-lg-6">
            <x-admin.card title="Unggah Pop-up Baru" class="h-100">
                <form action="{{ route('admin.popup.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="mb-3">
                        <label for="image" class="form-label small fw-medium mb-1">Pilih Gambar (Max: 2MB, format: jpg, png, webp)</label>
                        <input type="file" accept="image/jpeg,image/png,image/gif,image/webp" class="admin-input w-100 @error('image') is-invalid @enderror" id="image" name="image" required>
                        @error('image')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <button type="submit" class="btn-admin-primary">
                        <i class="bi bi-upload"></i>
                        <span>Unggah</span>
                    </button>
                </form>
            </x-admin.card>
        </div>

        <div class="col-lg-6">
            <x-admin.card title="Pop-up Aktif Saat Ini" class="h-100">
                <div class="text-center">
                    @if ($activePopup)
                        <p class="small mb-3" style="color: var(--admin-subtle);">Gambar berikut tampil sebagai pop-up pada halaman pengunjung.</p>
                        <img src="{{ cloudinary_url($activePopup->image_path) }}" alt="Pop-up Aktif" class="img-fluid rounded border" style="max-height: 220px;">
                    @else
                        <p class="small my-4" style="color: var(--admin-subtle);">Saat ini tidak ada pop-up yang aktif.</p>
                    @endif
                </div>
            </x-admin.card>
        </div>
    </div>

    <x-admin.table>
        <x-slot:head>
            <tr>
                <th>Preview</th>
                <th class="d-none d-md-table-cell">Path File</th>
                <th>Status</th>
                <th class="text-end">Aksi</th>
            </tr>
        </x-slot:head>

        <x-slot:body>
            @forelse ($popups as $popup)
                <tr>
                    <td>
                        <img src="{{ cloudinary_url($popup->image_path) }}" alt="Preview" width="120" class="rounded border">
                    </td>
                    <td class="d-none d-md-table-cell text-break"><code class="small">{{ $popup->image_path }}</code></td>
                    <td>
                        @if ($popup->is_active)
                            <x-admin.badge tone="success">Aktif</x-admin.badge>
                        @else
                            <x-admin.badge tone="neutral">Tidak Aktif</x-admin.badge>
                        @endif
                    </td>
                    <td class="text-end text-nowrap">
                        <div class="d-inline-flex gap-1">
                            @if (!$popup->is_active)
                                <form action="{{ route('admin.popup.setActive', $popup->id) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="btn-admin-secondary btn-admin-sm" title="Jadikan Aktif">
                                        <i class="bi bi-check-circle"></i>
                                        <span>Aktifkan</span>
                                    </button>
                                </form>
                            @endif

                            <form action="{{ route('admin.popup.destroy', $popup->id) }}" method="POST"
                                  data-confirm
                                  data-confirm-title="Hapus Gambar Pop-up"
                                  data-confirm-message="Anda yakin ingin menghapus gambar pop-up ini secara permanen?"
                                  data-confirm-label="Ya, Hapus"
                                  data-confirm-icon="bi-trash"
                                  data-confirm-tone="danger">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn-admin-danger btn-admin-sm" title="Hapus">
                                    <i class="bi bi-trash"></i>
                                    <span>Hapus</span>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <x-admin.empty-state colspan="4" icon="bi-bell" title="Belum ada gambar pop-up" description="Unggah banner pop-up baru melalui formulir di atas." />
            @endforelse
        </x-slot:body>

        @if($popups->hasPages())
            <x-slot:footer>
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 small" style="color: var(--admin-muted);">
                    <span>Menampilkan {{ $popups->firstItem() }}–{{ $popups->lastItem() }} dari {{ $popups->total() }} pop-up</span>
                    <div>{{ $popups->links('pagination::bootstrap-4') }}</div>
                </div>
            </x-slot:footer>
        @endif
    </x-admin.table>
@endsection
