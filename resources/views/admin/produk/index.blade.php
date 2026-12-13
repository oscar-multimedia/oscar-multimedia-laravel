@extends('layouts.app')

@section('title', 'Produk & Jasa')

@section('content')
    <x-admin.page-header
        title="Produk & Jasa"
        subtitle="Kelola barang fisik berstok dan layanan cetak atau desain">
        <x-slot:actions>
            <button type="button" class="btn-admin-primary" data-bs-toggle="modal" data-bs-target="#createModal">
                <i class="bi bi-plus-lg"></i>
                <span>Tambah Item</span>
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
        <x-slot:toolbar>
            <form method="GET" action="{{ route('admin.produk.index') }}" data-auto-filter class="row g-2 align-items-center">
                <div class="col-12 col-xl">
                    <div class="admin-search-wrap">
                        <i class="bi bi-search admin-search-icon"></i>
                        <input type="text" name="search" data-debounce="350" class="admin-input admin-search-input w-100" value="{{ request('search') }}" placeholder="Cari nama item atau SKU...">
                    </div>
                </div>
                <div class="col-6 col-sm-5 col-xl-3">
                    <select name="type" class="admin-input form-select w-100">
                        <option value="">Semua Tipe</option>
                        <option value="product" @selected(request('type') === 'product')>Barang Fisik</option>
                        <option value="service" @selected(request('type') === 'service')>Jasa</option>
                    </select>
                </div>
                <div class="col-6 col-sm-5 col-xl-3">
                    <select name="kategori_id" data-searchable-select data-search-placeholder="Cari kategori..." class="admin-input form-select w-100">
                        <option value="">Semua Kategori</option>
                        @foreach($kategoris as $kat)
                            <option value="{{ $kat->id }}" @selected((int) request('kategori_id') === $kat->id)>{{ $kat->nama_kategori }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-sm-2 col-xl-auto d-flex justify-content-sm-end">
                    <a href="{{ route('admin.produk.index') }}" class="btn-admin-secondary w-100 w-sm-auto" data-filter-reset>
                        <i class="bi bi-arrow-counterclockwise"></i>
                        <span>Reset</span>
                    </a>
                </div>
            </form>
        </x-slot:toolbar>

        <x-slot:head>
            <tr>
                <th>Item</th>
                <th>Tipe &amp; SKU</th>
                <th class="d-none d-md-table-cell">Kategori</th>
                <th class="text-end">Harga Jual</th>
                <th class="d-none d-lg-table-cell text-end">HPP</th>
                <th class="text-end">Stok</th>
                <th class="text-end">Aksi</th>
            </tr>
        </x-slot:head>

        <x-slot:body>
            @forelse($produks as $produk)
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            @if($produk->foto)
                                <img src="{{ cloudinary_url($produk->foto, 'f_webp,q_auto:eco,w_80,h_80,c_fill') }}" alt="{{ $produk->nama_produk }}" class="rounded border flex-shrink-0" style="width: 38px; height: 38px; object-fit: cover; border-color: var(--admin-border) !important;">
                            @else
                                <div class="rounded border d-flex align-items-center justify-content-center fw-semibold flex-shrink-0" style="width: 38px; height: 38px; background-color: var(--admin-bg); border-color: var(--admin-border) !important; color: var(--admin-muted); font-size: 0.72rem;">
                                    {{ strtoupper(substr($produk->nama_produk, 0, 2)) }}
                                </div>
                            @endif
                            <div class="min-w-0">
                                <div class="fw-medium">{{ $produk->nama_produk }}</div>
                                <div class="d-md-none" style="font-size: 0.72rem; color: var(--admin-muted);">{{ $produk->kategori->nama_kategori ?? 'Tanpa kategori' }}</div>
                                @if(!$produk->is_active)
                                    <span style="font-size: 0.72rem; color: var(--admin-muted);">Nonaktif di katalog</span>
                                @endif
                            </div>
                        </div>
                    </td>
                    <td class="text-nowrap">
                        @if($produk->isService())
                            <x-admin.badge tone="neutral">Jasa</x-admin.badge>
                        @else
                            <x-admin.badge tone="warning">Barang</x-admin.badge>
                            @if($produk->sku)
                                <span class="font-monospace ms-1" style="font-size: 0.74rem; color: var(--admin-muted);">{{ $produk->sku }}</span>
                            @endif
                        @endif
                    </td>
                    <td class="d-none d-md-table-cell" style="color: var(--admin-muted);">{{ $produk->kategori->nama_kategori ?? 'Tanpa kategori' }}</td>
                    <td class="text-end tabular-nums fw-medium text-nowrap">
                        Rp {{ number_format($produk->harga, 0, ',', '.') }}@if($produk->harga > 0 && $produk->unitLabel() !== 'item')<span class="small fw-normal" style="color: var(--admin-muted);"> / {{ $produk->unitLabel() }}</span>@endif
                    </td>
                    <td class="d-none d-lg-table-cell text-end tabular-nums text-nowrap" style="color: var(--admin-muted);">
                        {{ $produk->cost_price > 0 ? 'Rp ' . number_format($produk->cost_price, 0, ',', '.') : '-' }}
                    </td>
                    <td class="text-end tabular-nums text-nowrap">
                        @if($produk->isService())
                            <span style="color: var(--admin-subtle);">-</span>
                        @else
                            <span class="fw-semibold" style="color: {{ $produk->isLowStock() ? 'var(--admin-danger-text)' : 'var(--admin-text)' }};">
                                {{ $produk->stock }}
                            </span>
                        @endif
                    </td>
                    <td class="text-end text-nowrap">
                        <div class="d-inline-flex gap-1">
                            <a href="{{ route('admin.produk.options.edit', $produk) }}" class="btn-admin-secondary btn-admin-sm" title="Atur Opsi & Upload Desain">
                                <i class="bi bi-sliders"></i>
                                <span>Opsi{{ $produk->option_groups_count > 0 ? ' (' . $produk->option_groups_count . ')' : '' }}</span>
                            </a>
                            <button type="button" class="btn-admin-secondary btn-admin-sm" data-bs-toggle="modal" data-bs-target="#editModal{{ $produk->id }}">
                                <i class="bi bi-pencil-square"></i>
                                <span>Edit</span>
                            </button>
                            <form action="{{ route('admin.produk.destroy', $produk) }}" method="POST" class="d-inline"
                                  data-confirm
                                  data-confirm-title="Hapus Item"
                                  data-confirm-message="Yakin ingin menghapus &quot;{{ $produk->nama_produk }}&quot;?"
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
                <x-admin.empty-state
                    icon="bi-box-seam"
                    title="Belum ada produk atau jasa"
                    description="Tambahkan item barang fisik atau layanan jasa pertama Anda."
                    colspan="7" />
            @endforelse
        </x-slot:body>

        @if($produks->hasPages())
            <x-slot:footer>
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 small" style="color: var(--admin-muted);">
                    <span>Menampilkan {{ $produks->firstItem() }}–{{ $produks->lastItem() }} dari {{ $produks->total() }} item</span>
                    <div>{{ $produks->links('pagination::bootstrap-4') }}</div>
                </div>
            </x-slot:footer>
        @endif
    </x-admin.table>

    {{-- Modal Edit per Produk (di luar table agar HTML valid) --}}
    <div data-filter-modals>
    @foreach($produks as $produk)
        <x-admin.modal :id="'editModal' . $produk->id" :title="'Edit Item: ' . $produk->nama_produk" :formId="'editForm' . $produk->id" submitLabel="Simpan Perubahan">
            <form id="editForm{{ $produk->id }}" method="POST" action="{{ route('admin.produk.update', $produk) }}" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <div class="admin-section-title">1. Informasi Dasar</div>
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label small fw-medium mb-1">Nama Produk / Jasa *</label>
                        <input type="text" name="nama_produk" class="admin-input w-100" value="{{ $produk->nama_produk }}" required>
                    </div>
                    <div class="col-12 col-sm-6 col-md-4">
                        <label class="form-label small fw-medium mb-1">Kategori *</label>
                        <select name="kategori_id" data-searchable-select data-search-placeholder="Cari kategori..." class="admin-input form-select w-100" required>
                            @foreach($kategoris as $kategori)
                                <option value="{{ $kategori->id }}" @selected($produk->kategori_id == $kategori->id)>{{ $kategori->nama_kategori }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-sm-6 col-md-4">
                        <label class="form-label small fw-medium mb-1">Tipe Item</label>
                        <select name="type" class="admin-input form-select w-100 js-item-type-select" required>
                            <option value="product" @selected(($produk->type ?? 'product') === 'product')>Barang Fisik (Pakai Stok)</option>
                            <option value="service" @selected($produk->type === 'service')>Jasa (Tanpa Stok)</option>
                        </select>
                    </div>
                    <div class="col-12 col-md-4 js-sku-field">
                        <label class="form-label small fw-medium mb-1">SKU (Opsional)</label>
                        <input type="text" name="sku" class="admin-input font-monospace w-100" value="{{ $produk->sku }}">
                    </div>
                </div>

                <div class="admin-section-divider">
                    <div class="admin-section-title">2. Harga &amp; Inventaris</div>
                    <div class="row g-3">
                        <div class="col-6 col-md-3">
                            <label class="form-label small fw-medium mb-1">Harga Jual</label>
                            <input type="number" name="harga" class="admin-input tabular-nums w-100" min="0" max="1000000000" value="{{ $produk->harga }}">
                        </div>
                        <div class="col-6 col-md-3 js-stock-field">
                            <label class="form-label small fw-medium mb-1">HPP / Modal</label>
                            <input type="number" name="cost_price" class="admin-input tabular-nums w-100" min="0" max="1000000000" value="{{ $produk->cost_price }}">
                        </div>
                        <div class="col-6 col-md-3 js-stock-field">
                            <label class="form-label small fw-medium mb-1">Stok</label>
                            <input type="number" name="stock" class="admin-input tabular-nums w-100 js-stock-input" min="0" max="1000000" value="{{ $produk->stock }}">
                        </div>
                        <div class="col-6 col-md-3 js-stock-field">
                            <label class="form-label small fw-medium mb-1">Min. Stok</label>
                            <input type="number" name="min_stock" class="admin-input tabular-nums w-100 js-stock-input" min="0" max="1000000" value="{{ $produk->min_stock }}">
                        </div>
                        <div class="col-12 col-md-9 d-none align-items-center js-service-stock-note">
                            <div class="small px-3 py-2 rounded w-100" style="background-color: var(--admin-bg); color: var(--admin-muted); border: 1px solid var(--admin-border);">
                                Item bertipe <strong>Jasa</strong> tidak memakai stok gudang dan tidak masuk peringatan stok menipis.
                            </div>
                        </div>
                    </div>
                </div>

                <div class="admin-section-divider">
                    <div class="admin-section-title">3. Pengaturan Harga Percetakan</div>
                    <input type="hidden" name="_has_price_tiers" value="1">
                    <div class="row g-3">
                        <div class="col-12 col-md-5">
                            <label class="form-label small fw-medium mb-1">Mode Hitung Harga</label>
                            <select name="pricing_mode" class="admin-input form-select w-100 js-pricing-mode-select">
                                <option value="unit" @selected($produk->pricingMode() === 'unit')>Satuan Biasa (per item / pcs)</option>
                                <option value="area_m2" @selected($produk->pricingMode() === 'area_m2')>Luas Meter Persegi (m2)</option>
                                <option value="pages" @selected($produk->pricingMode() === 'pages')>Halaman Dokumen / Buku</option>
                                <option value="sheet_fit" @selected($produk->pricingMode() === 'sheet_fit')>Stiker Lembaran A3+ Auto-Fit</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label small fw-medium mb-1">Satuan Tampil</label>
                            <input type="text" name="unit_label" class="admin-input w-100" maxlength="30" value="{{ $produk->unitLabel() }}" placeholder="pcs / m2 / lembar A3+">
                        </div>
                        <div class="col-6 col-md-2">
                            <label class="form-label small fw-medium mb-1">Min. Order</label>
                            <input type="number" name="min_order_qty" class="admin-input tabular-nums w-100" min="1" max="10000" value="{{ $produk->min_order_qty ?? 1 }}">
                        </div>
                        <div class="col-6 col-md-2">
                            <label class="form-label small fw-medium mb-1">Kelipatan</label>
                            <input type="number" name="qty_step" class="admin-input tabular-nums w-100" min="1" max="10000" value="{{ $produk->qty_step ?? 1 }}">
                        </div>
                        <div class="col-6 col-md-4 js-min-area-field {{ $produk->pricingMode() === 'area_m2' ? '' : 'd-none' }}">
                            <label class="form-label small fw-medium mb-1">Minimal Luas (m2)</label>
                            <input type="number" name="min_area_m2" class="admin-input tabular-nums w-100" min="0" max="100" step="0.01" value="{{ number_format((float) ($produk->min_area_m2 ?? 1.00), 2, '.', '') }}">
                        </div>
                    </div>

                    <div class="mt-3 p-3 rounded-3 border js-price-tiers-wrap" style="background-color: var(--admin-bg); border-color: var(--admin-border) !important;">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                            <div>
                                <div class="small fw-semibold" style="color: var(--admin-text);">Harga Grosir Bertingkat (Opsional)</div>
                                <div class="small" style="color: var(--admin-muted); font-size: 0.75rem;">Harga satuan otomatis turun saat jumlah pesanan mencapai batas minimal</div>
                            </div>
                            <button type="button" class="btn-admin-secondary btn-admin-sm js-add-tier-btn">
                                <i class="bi bi-plus-lg"></i>
                                <span>Tambah Tingkatan</span>
                            </button>
                        </div>
                        <div class="d-flex flex-column gap-2 js-price-tiers-list">
                            @foreach($produk->normalizedPriceTiers() as $tIdx => $tier)
                                <div class="row g-2 align-items-center js-tier-row">
                                    <div class="col-5">
                                        <input type="number" name="price_tiers[{{ $tIdx }}][min_qty]" class="admin-input tabular-nums w-100 js-tier-min-qty" min="1" max="10000" value="{{ $tier['min_qty'] }}" placeholder="Min. Qty" required>
                                    </div>
                                    <div class="col-5">
                                        <input type="number" name="price_tiers[{{ $tIdx }}][unit_price]" class="admin-input tabular-nums w-100 js-tier-unit-price" min="0" max="1000000000" value="{{ $tier['unit_price'] }}" placeholder="Harga Satuan Rp" required>
                                    </div>
                                    <div class="col-2 text-end">
                                        <button type="button" class="btn-admin-danger btn-admin-sm js-remove-tier-btn" title="Hapus Tingkatan">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        <div class="small js-price-tiers-empty {{ empty($produk->normalizedPriceTiers()) ? '' : 'd-none' }}" style="color: var(--admin-muted);">
                            Belum ada harga grosir. Harga jual normal akan dipakai untuk semua jumlah.
                        </div>
                    </div>
                </div>

                <div class="admin-section-divider">
                    <div class="admin-section-title">4. Deskripsi &amp; Media</div>
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label small fw-medium mb-1">Deskripsi</label>
                            <textarea name="deskripsi" rows="2" class="admin-input w-100">{{ $produk->deskripsi }}</textarea>
                        </div>
                        <div class="col-md-7">
                            <label class="form-label small fw-medium mb-1">Ganti Foto (Opsional)</label>
                            <input type="file" name="foto" accept="image/jpeg,image/png,image/webp" class="admin-input w-100">
                        </div>
                        <div class="col-md-5 d-flex flex-column justify-content-end gap-2">
                            <div class="form-check">
                                <input type="hidden" name="is_active" value="0">
                                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="activeEdit{{ $produk->id }}" @checked($produk->is_active)>
                                <label class="form-check-label small" for="activeEdit{{ $produk->id }}">Aktif di Katalog &amp; POS</label>
                            </div>
                            <div class="form-check">
                                <input type="hidden" name="needs_design" value="0">
                                <input class="form-check-input" type="checkbox" name="needs_design" value="1" id="needsDesignEdit{{ $produk->id }}" @checked($produk->needs_design)>
                                <label class="form-check-label small" for="needsDesignEdit{{ $produk->id }}">Butuh Upload Desain</label>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </x-admin.modal>
    @endforeach
    </div>

    {{-- Modal Tambah Item --}}
    <x-admin.modal id="createModal" title="Tambah Produk / Jasa Baru" formId="createForm" submitLabel="Simpan Item">
        <form id="createForm" method="POST" action="{{ route('admin.produk.store') }}" enctype="multipart/form-data">
            @csrf

            <div class="admin-section-title">1. Informasi Dasar</div>
            <div class="row g-3">
                <div class="col-12">
                    <label class="form-label small fw-medium mb-1">Nama Produk / Jasa *</label>
                    <input type="text" name="nama_produk" class="admin-input w-100" required placeholder="Contoh: Tinta Epson 003 Original">
                </div>
                <div class="col-12 col-sm-6 col-md-4">
                    <label class="form-label small fw-medium mb-1">Kategori *</label>
                    <select name="kategori_id" data-searchable-select data-search-placeholder="Cari kategori..." class="admin-input form-select w-100" required>
                        <option value="" disabled selected>-- Pilih Kategori --</option>
                        @foreach($kategoris as $kategori)
                            <option value="{{ $kategori->id }}">{{ $kategori->nama_kategori }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-md-4">
                    <label class="form-label small fw-medium mb-1">Tipe Item</label>
                    <select name="type" class="admin-input form-select w-100 js-item-type-select" required>
                        <option value="product" selected>Barang Fisik (Pakai Stok)</option>
                        <option value="service">Jasa (Tanpa Stok)</option>
                    </select>
                </div>
                <div class="col-12 col-md-4 js-sku-field">
                    <label class="form-label small fw-medium mb-1">SKU (Opsional)</label>
                    <input type="text" name="sku" class="admin-input font-monospace w-100" placeholder="TNT-EPS-003">
                </div>
            </div>

            <div class="admin-section-divider">
                <div class="admin-section-title">2. Harga &amp; Inventaris</div>
                <div class="row g-3">
                    <div class="col-6 col-md-3">
                        <label class="form-label small fw-medium mb-1">Harga Jual</label>
                        <input type="number" name="harga" class="admin-input tabular-nums w-100" min="0" max="1000000000" placeholder="0">
                    </div>
                    <div class="col-6 col-md-3 js-stock-field">
                        <label class="form-label small fw-medium mb-1">HPP / Modal</label>
                        <input type="number" name="cost_price" class="admin-input tabular-nums w-100" min="0" max="1000000000" value="0">
                    </div>
                    <div class="col-6 col-md-3 js-stock-field">
                        <label class="form-label small fw-medium mb-1">Stok Awal</label>
                        <input type="number" name="stock" class="admin-input tabular-nums w-100 js-stock-input" min="0" max="1000000" value="0">
                    </div>
                    <div class="col-6 col-md-3 js-stock-field">
                        <label class="form-label small fw-medium mb-1">Min. Stok</label>
                        <input type="number" name="min_stock" class="admin-input tabular-nums w-100 js-stock-input" min="0" max="1000000" value="0">
                    </div>
                    <div class="col-12 col-md-9 d-none align-items-center js-service-stock-note">
                        <div class="small px-3 py-2 rounded w-100" style="background-color: var(--admin-bg); color: var(--admin-muted); border: 1px solid var(--admin-border);">
                            Item bertipe <strong>Jasa</strong> tidak memakai stok gudang dan tidak masuk peringatan stok menipis.
                        </div>
                    </div>
                </div>
            </div>

            <div class="admin-section-divider">
                <div class="admin-section-title">3. Pengaturan Harga Percetakan</div>
                <input type="hidden" name="_has_price_tiers" value="1">
                <div class="row g-3">
                    <div class="col-12 col-md-5">
                        <label class="form-label small fw-medium mb-1">Mode Hitung Harga</label>
                        <select name="pricing_mode" class="admin-input form-select w-100 js-pricing-mode-select">
                            <option value="unit" selected>Satuan Biasa (per item / pcs)</option>
                            <option value="area_m2">Luas Meter Persegi (m2)</option>
                            <option value="pages">Halaman Dokumen / Buku</option>
                            <option value="sheet_fit">Stiker Lembaran A3+ Auto-Fit</option>
                        </select>
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label small fw-medium mb-1">Satuan Tampil</label>
                        <input type="text" name="unit_label" class="admin-input w-100" maxlength="30" value="item" placeholder="pcs / m2 / lembar A3+">
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label small fw-medium mb-1">Min. Order</label>
                        <input type="number" name="min_order_qty" class="admin-input tabular-nums w-100" min="1" max="10000" value="1">
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label small fw-medium mb-1">Kelipatan</label>
                        <input type="number" name="qty_step" class="admin-input tabular-nums w-100" min="1" max="10000" value="1">
                    </div>
                    <div class="col-6 col-md-4 js-min-area-field d-none">
                        <label class="form-label small fw-medium mb-1">Minimal Luas (m2)</label>
                        <input type="number" name="min_area_m2" class="admin-input tabular-nums w-100" min="0" max="100" step="0.01" value="1.00">
                    </div>
                </div>

                <div class="mt-3 p-3 rounded-3 border js-price-tiers-wrap" style="background-color: var(--admin-bg); border-color: var(--admin-border) !important;">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                        <div>
                            <div class="small fw-semibold" style="color: var(--admin-text);">Harga Grosir Bertingkat (Opsional)</div>
                            <div class="small" style="color: var(--admin-muted); font-size: 0.75rem;">Harga satuan otomatis turun saat jumlah pesanan mencapai batas minimal</div>
                        </div>
                        <button type="button" class="btn-admin-secondary btn-admin-sm js-add-tier-btn">
                            <i class="bi bi-plus-lg"></i>
                            <span>Tambah Tingkatan</span>
                        </button>
                    </div>
                    <div class="d-flex flex-column gap-2 js-price-tiers-list"></div>
                    <div class="small js-price-tiers-empty" style="color: var(--admin-muted);">
                        Belum ada harga grosir. Harga jual normal akan dipakai untuk semua jumlah.
                    </div>
                </div>
            </div>

            <div class="admin-section-divider">
                <div class="admin-section-title">4. Deskripsi &amp; Foto</div>
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label small fw-medium mb-1">Deskripsi</label>
                        <textarea name="deskripsi" rows="2" class="admin-input w-100" placeholder="Spesifikasi singkat produk atau jasa"></textarea>
                    </div>
                    <div class="col-12 col-md-7">
                        <label class="form-label small fw-medium mb-1">Foto Produk</label>
                        <input type="file" name="foto" id="foto" accept="image/jpeg,image/png,image/webp" class="admin-input w-100">
                        <img id="previewFoto" src="#" alt="Preview Foto" class="mt-2 rounded border" style="max-width: 140px; display: none;"/>
                    </div>
                    <div class="col-12 col-md-5 d-flex align-items-end">
                        <div class="form-check">
                            <input type="hidden" name="needs_design" value="0">
                            <input class="form-check-input js-needs-design-auto" type="checkbox" name="needs_design" value="1" id="needsDesignCreate">
                            <label class="form-check-label small" for="needsDesignCreate">Butuh Upload Desain</label>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </x-admin.modal>
@endsection

@push('scripts')
<script>
    const inputFoto = document.getElementById('foto');
    const previewFoto = document.getElementById('previewFoto');
    if (inputFoto && previewFoto) {
        inputFoto.addEventListener('change', function () {
            const file = this.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = e => {
                    previewFoto.src = e.target.result;
                    previewFoto.style.display = 'block';
                };
                reader.readAsDataURL(file);
            } else {
                previewFoto.style.display = 'none';
            }
        });
    }

    // Sembunyikan kolom stok & min_stock saat tipe item adalah Jasa (service)
    window.initAdminProductTypeFields = function (root) {
        (root || document).querySelectorAll('.js-item-type-select').forEach(function (select) {
            if (select.dataset.typeBound) return;
            select.dataset.typeBound = '1';
            const form = select.closest('form');
            if (!form) return;

            function syncTypeFields() {
                const isService = select.value === 'service';
                form.querySelectorAll('.js-stock-field').forEach(el => {
                    el.classList.toggle('d-none', isService);
                });
                form.querySelectorAll('.js-stock-input').forEach(input => {
                    input.disabled = isService;
                    if (isService) input.value = '0';
                });
                const skuField = form.querySelector('.js-sku-field');
                if (skuField) skuField.classList.toggle('d-none', isService);
                const note = form.querySelector('.js-service-stock-note');
                if (note) {
                    note.classList.toggle('d-none', !isService);
                    note.classList.toggle('d-flex', isService);
                }
                const needsDesignAuto = form.querySelector('.js-needs-design-auto');
                if (needsDesignAuto) {
                    needsDesignAuto.checked = isService;
                }
            }

            select.addEventListener('change', syncTypeFields);
            syncTypeFields();
        });

        (root || document).querySelectorAll('.js-pricing-mode-select').forEach(function (select) {
            if (select.dataset.pricingBound) return;
            select.dataset.pricingBound = '1';
            const form = select.closest('form');
            if (!form) return;

            function syncPricingFields() {
                const isArea = select.value === 'area_m2';
                const minAreaWrap = form.querySelector('.js-min-area-field');
                if (minAreaWrap) {
                    minAreaWrap.classList.toggle('d-none', !isArea);
                }
            }

            select.addEventListener('change', syncPricingFields);
            syncPricingFields();
        });

        (root || document).querySelectorAll('.js-price-tiers-wrap').forEach(function (wrap) {
            if (wrap.dataset.tiersBound) return;
            wrap.dataset.tiersBound = '1';

            const list = wrap.querySelector('.js-price-tiers-list');
            const emptyHint = wrap.querySelector('.js-price-tiers-empty');
            const addBtn = wrap.querySelector('.js-add-tier-btn');
            if (!list || !addBtn) return;

            function reindexTiers() {
                const rows = list.querySelectorAll('.js-tier-row');
                rows.forEach(function (row, idx) {
                    const minInput = row.querySelector('.js-tier-min-qty');
                    const priceInput = row.querySelector('.js-tier-unit-price');
                    if (minInput) minInput.name = `price_tiers[${idx}][min_qty]`;
                    if (priceInput) priceInput.name = `price_tiers[${idx}][unit_price]`;
                });
                if (emptyHint) {
                    emptyHint.classList.toggle('d-none', rows.length > 0);
                }
            }

            function bindRemove(btn) {
                if (btn.dataset.removeBound) return;
                btn.dataset.removeBound = '1';
                btn.addEventListener('click', function () {
                    const row = btn.closest('.js-tier-row');
                    if (row) {
                        row.remove();
                        reindexTiers();
                    }
                });
            }

            list.querySelectorAll('.js-remove-tier-btn').forEach(bindRemove);
            reindexTiers();

            addBtn.addEventListener('click', function () {
                const row = document.createElement('div');
                row.className = 'row g-2 align-items-center js-tier-row';
                row.innerHTML = `
                    <div class="col-5">
                        <input type="number" class="admin-input tabular-nums w-100 js-tier-min-qty" min="1" max="10000" placeholder="Min. Qty" required>
                    </div>
                    <div class="col-5">
                        <input type="number" class="admin-input tabular-nums w-100 js-tier-unit-price" min="0" max="1000000000" placeholder="Harga Satuan Rp" required>
                    </div>
                    <div class="col-2 text-end">
                        <button type="button" class="btn-admin-danger btn-admin-sm js-remove-tier-btn" title="Hapus Tingkatan">
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                `;
                list.appendChild(row);
                bindRemove(row.querySelector('.js-remove-tier-btn'));
                reindexTiers();
            });
        });
    };

    window.initAdminProductTypeFields(document);
</script>
@endpush
