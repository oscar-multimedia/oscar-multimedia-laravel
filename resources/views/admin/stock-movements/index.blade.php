@extends('layouts.app')

@section('title', 'Kartu Stok & Restock')

@section('content')
    <x-admin.page-header
        title="Kartu Stok & Restock Barang"
        subtitle="Audit seluruh pergerakan barang fisik dan catat penambahan stok masuk">
        <x-slot:actions>
            <a href="{{ route('admin.stock-movements.export', request()->query()) }}" data-export-base="{{ route('admin.stock-movements.export') }}" class="btn-admin-secondary">
                <i class="bi bi-file-earmark-excel"></i>
                <span>Export Excel</span>
            </a>
            <button type="button" class="btn-admin-primary" data-bs-toggle="modal" data-bs-target="#restockModal">
                <i class="bi bi-plus-lg"></i>
                <span>Restock Barang Masuk</span>
            </button>
        </x-slot:actions>
    </x-admin.page-header>

    @if($errors->any())
        <div class="alert alert-danger py-2 small mb-3">{{ $errors->first() }}</div>
    @endif

    <x-admin.table>
        <x-slot:toolbar>
            <form method="GET" action="{{ route('admin.stock-movements.index') }}" data-auto-filter class="row g-2 align-items-center">
                <div class="col-12 col-xl-4">
                    <select name="produk_id" data-searchable-select data-search-placeholder="Cari nama produk..." class="admin-input form-select w-100">
                        <option value="">Semua Produk</option>
                        @foreach($produks as $p)
                            <option value="{{ $p->id }}" @selected((int) request('produk_id') === $p->id)>{{ $p->nama_produk }} (Stok: {{ $p->stock }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-xl-2">
                    <select name="type" class="admin-input form-select w-100">
                        <option value="">Semua Tipe Mutasi</option>
                        @foreach(['restock_in', 'order_out', 'order_cancel_in', 'opname_adjustment', 'manual_adjustment'] as $t)
                            <option value="{{ $t }}" @selected(request('type') === $t)>{{ $t }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-sm-3 col-xl-2">
                    <input type="date" name="date_from" class="admin-input w-100" value="{{ request('date_from') }}" title="Dari tanggal">
                </div>
                <div class="col-6 col-sm-3 col-xl-2">
                    <input type="date" name="date_to" class="admin-input w-100" value="{{ request('date_to') }}" title="Sampai tanggal">
                </div>
                <div class="col-12 col-xl-auto d-flex justify-content-xl-end">
                    <a href="{{ route('admin.stock-movements.index') }}" class="btn-admin-secondary w-100 w-xl-auto" data-filter-reset>
                        <i class="bi bi-arrow-counterclockwise"></i>
                        <span>Reset</span>
                    </a>
                </div>
            </form>
        </x-slot:toolbar>

        <x-slot:head>
            <tr>
                <th>Waktu</th>
                <th>Produk</th>
                <th>Tipe</th>
                <th class="text-end">Perubahan</th>
                <th class="text-end">Sebelum → Sesudah</th>
                <th class="d-none d-lg-table-cell">Petugas</th>
                <th style="min-width: 170px;">Keterangan</th>
            </tr>
        </x-slot:head>

        <x-slot:body>
            @forelse($movements as $move)
                <tr>
                    <td class="tabular-nums text-nowrap" style="color: var(--admin-muted);">{{ $move->created_at->format('d M Y H:i') }}</td>
                    <td class="fw-medium">{{ $move->produk?->nama_produk }}</td>
                    <td class="text-nowrap"><x-admin.badge tone="neutral">{{ $move->type }}</x-admin.badge></td>
                    <td class="text-end tabular-nums fw-semibold text-nowrap" style="color: {{ $move->quantity < 0 ? 'var(--admin-danger-text)' : 'var(--admin-success-text)' }};">
                        {{ $move->quantity > 0 ? '+' . $move->quantity : $move->quantity }}
                    </td>
                    <td class="text-end tabular-nums text-nowrap">{{ $move->stock_before }} → <strong>{{ $move->stock_after }}</strong></td>
                    <td class="d-none d-lg-table-cell text-nowrap" style="color: var(--admin-muted);">{{ $move->user?->name ?? '-' }}</td>
                    <td style="color: var(--admin-muted); min-width: 170px;">{{ $move->notes }}</td>
                </tr>
            @empty
                <x-admin.empty-state icon="bi-arrow-left-right" title="Belum ada mutasi stok" description="Riwayat restock, penjualan, dan penyesuaian opname akan tercatat di sini." colspan="7" />
            @endforelse
        </x-slot:body>

        @if($movements->hasPages())
            <x-slot:footer>
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 small" style="color: var(--admin-muted);">
                    <span>Menampilkan {{ $movements->firstItem() }}–{{ $movements->lastItem() }} dari {{ $movements->total() }} mutasi</span>
                    <div>{{ $movements->links('pagination::bootstrap-4') }}</div>
                </div>
            </x-slot:footer>
        @endif
    </x-admin.table>

    <x-admin.modal id="restockModal" title="Restock Barang Masuk" size="md" formId="restockForm" submitLabel="Simpan Restock">
        <form id="restockForm" method="POST" action="{{ route('admin.stock-movements.restock') }}" class="d-flex flex-column gap-3">
            @csrf
            <div>
                <label class="form-label small fw-medium mb-1">Barang Fisik *</label>
                <select name="produk_id" data-searchable-select data-search-placeholder="Cari nama barang..." class="admin-input form-select w-100" required>
                    <option value="" disabled selected>-- Pilih Barang Fisik --</option>
                    @foreach($produks as $p)
                        <option value="{{ $p->id }}">{{ $p->nama_produk }} (Stok saat ini: {{ $p->stock }})</option>
                    @endforeach
                </select>
            </div>
            <div class="row g-2">
                <div class="col-6">
                    <label class="form-label small fw-medium mb-1">Jumlah Masuk *</label>
                    <input type="number" name="quantity" class="admin-input tabular-nums w-100" min="1" max="100000" required>
                </div>
                <div class="col-6">
                    <label class="form-label small fw-medium mb-1">HPP Baru (Opsional)</label>
                    <input type="number" name="unit_cost" class="admin-input tabular-nums w-100" min="0" max="1000000000" placeholder="Sama dg saat ini">
                </div>
            </div>
            <div>
                <label class="form-label small fw-medium mb-1">Catatan Supplier</label>
                <input type="text" name="notes" class="admin-input w-100" placeholder="Contoh: Kulakan dari Supplier Jaya">
            </div>
        </form>
    </x-admin.modal>
@endsection
