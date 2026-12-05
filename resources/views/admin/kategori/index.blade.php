@extends('layouts.app')

@section('title', 'Kategori Produk')

@section('content')
    <x-admin.page-header title="Kategori Produk" subtitle="Kelompokkan barang fisik dan layanan jasa di katalog">
        <x-slot:actions>
            <button type="button" class="btn-admin-primary" data-bs-toggle="modal" data-bs-target="#createModal">
                <i class="bi bi-plus-lg"></i>
                <span>Tambah Kategori</span>
            </button>
        </x-slot:actions>
    </x-admin.page-header>

    @if($errors->any())
        <div class="alert alert-danger py-2 small mb-3">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <x-admin.table>
        <x-slot:head>
            <tr>
                <th style="width: 60px;">No</th>
                <th>Nama Kategori</th>
                <th class="text-end" style="width: 180px;">Aksi</th>
            </tr>
        </x-slot:head>

        <x-slot:body>
            @forelse ($kategori as $item)
                <tr>
                    <td class="tabular-nums" style="color: var(--admin-muted);">{{ $kategori->firstItem() + $loop->index }}</td>
                    <td class="fw-medium">{{ $item->nama_kategori }}</td>
                    <td class="text-end text-nowrap">
                        <div class="d-inline-flex gap-1">
                            <button type="button" class="btn-admin-secondary btn-admin-sm" data-bs-toggle="modal" data-bs-target="#editModal{{ $item->id }}">
                                <i class="bi bi-pencil-square"></i>
                                <span>Edit</span>
                            </button>
                            <form action="{{ route('admin.kategori.destroy', $item) }}" method="POST" class="d-inline"
                                  data-confirm
                                  data-confirm-title="Hapus Kategori"
                                  data-confirm-message="Yakin ingin menghapus kategori &quot;{{ $item->nama_kategori }}&quot;?"
                                  data-confirm-label="Ya, Hapus"
                                  data-confirm-icon="bi-trash"
                                  data-confirm-tone="danger">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn-admin-danger btn-admin-sm">
                                    <i class="bi bi-trash"></i>
                                    <span>Hapus</span>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <x-admin.empty-state icon="bi-boxes" title="Belum ada kategori" description="Tambahkan kategori produk pertama Anda." colspan="3" />
            @endforelse
        </x-slot:body>

        @if($kategori->hasPages())
            <x-slot:footer>
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 small" style="color: var(--admin-muted);">
                    <span>Menampilkan {{ $kategori->firstItem() }}–{{ $kategori->lastItem() }} dari {{ $kategori->total() }} kategori</span>
                    <div>{{ $kategori->links('pagination::bootstrap-4') }}</div>
                </div>
            </x-slot:footer>
        @endif
    </x-admin.table>

    @foreach ($kategori as $item)
        <x-admin.modal :id="'editModal' . $item->id" title="Edit Kategori" size="md" :formId="'editKategoriForm' . $item->id" submitLabel="Simpan Perubahan">
            <form id="editKategoriForm{{ $item->id }}" method="POST" action="{{ route('admin.kategori.update', $item) }}">
                @csrf
                @method('PUT')
                <div>
                    <label class="form-label small fw-medium mb-1">Nama Kategori *</label>
                    <input type="text" name="nama_kategori" class="admin-input w-100" value="{{ $item->nama_kategori }}" required>
                </div>
            </form>
        </x-admin.modal>
    @endforeach

    <x-admin.modal id="createModal" title="Tambah Kategori Baru" size="md" formId="createKategoriForm" submitLabel="Simpan">
        <form id="createKategoriForm" method="POST" action="{{ route('admin.kategori.store') }}">
            @csrf
            <div>
                <label class="form-label small fw-medium mb-1">Nama Kategori *</label>
                <input type="text" name="nama_kategori" class="admin-input w-100" required placeholder="Contoh: Digital Printing">
            </div>
        </form>
    </x-admin.modal>
@endsection
