@extends('layouts.app')

@section('title', 'Buat Pesanan Baru (POS)')

@section('content')
    <x-admin.page-header
        title="Buat Pesanan Baru"
        subtitle="Isi data pelanggan, pilih produk atau jasa dari katalog, lalu periksa ringkasan nota di kanan"
        :backUrl="route('admin.orders.index')" />

    @if($errors->any())
        <div class="admin-alert-danger mb-3">
            <div class="fw-semibold mb-1"><i class="bi bi-exclamation-circle me-1"></i>Periksa kembali isian pesanan Anda:</div>
            <ul class="mb-0 ps-3">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div id="posClientErrorBox" class="admin-alert-danger mb-3 d-none" role="alert">
        <i class="bi bi-exclamation-circle me-1"></i><span id="posClientErrorText"></span>
    </div>

    <form action="{{ route('admin.orders.store') }}" method="POST" id="posOrderForm">
        @csrf
        <div class="row g-4 align-items-stretch">
            {{-- KOLOM KIRI (7 KOL di Desktop XL, Penuh di Tablet/Mobile): Data Pelanggan + Katalog --}}
            <div class="col-xl-7 d-flex flex-column gap-3">
                {{-- Card 1: Data Pelanggan & Pengambilan --}}
                <div class="admin-card">
                    <div class="admin-card-header py-2 px-3">
                        <h2 class="mb-0 fw-semibold" style="font-size: 0.9rem; color: var(--admin-text);">Data Pelanggan & Pengambilan</h2>
                    </div>
                    <div class="p-3">
                        <div class="row g-2">
                            <div class="col-12 col-sm-6 col-md-4">
                                <label class="form-label small fw-medium mb-1">Sumber Pesanan</label>
                                <select name="channel" id="channelSelect" class="admin-input form-select w-100" required>
                                    <option value="walk_in" @selected(old('channel', 'walk_in') === 'walk_in')>Walk-in (Datang ke Toko)</option>
                                    <option value="whatsapp" @selected(old('channel') === 'whatsapp')>WhatsApp</option>
                                </select>
                            </div>
                            <div class="col-12 col-sm-6 col-md-4">
                                <label class="form-label small fw-medium mb-1">Nama Pelanggan *</label>
                                <input type="text" name="customer_name" id="customerNameInput" class="admin-input w-100 @error('customer_name') is-invalid @enderror" value="{{ old('customer_name') }}" placeholder="Nama pemesan..." minlength="2" maxlength="100" required>
                                @error('customer_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12 col-sm-6 col-md-4">
                                <label class="form-label small fw-medium mb-1">No. WhatsApp / HP</label>
                                <input type="tel" inputmode="numeric" data-digits-only maxlength="15" name="customer_phone" id="customerPhoneInput" class="admin-input w-100 @error('customer_phone') is-invalid @enderror" value="{{ old('customer_phone') }}" placeholder="08xxxxxxxxxx">
                                @error('customer_phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12 col-sm-6 col-md-4">
                                <label class="form-label small fw-medium mb-1">Metode Pengambilan</label>
                                <select name="delivery_method" id="deliveryMethodSelect" class="admin-input form-select w-100" required>
                                    <option value="pickup" @selected(old('delivery_method', 'pickup') === 'pickup')>Pick Up di Toko</option>
                                    <option value="delivery" @selected(old('delivery_method') === 'delivery')>Diantar</option>
                                </select>
                            </div>
                            <div class="col-12 col-sm-6 col-md-4">
                                <label class="form-label small fw-medium mb-1">Estimasi Selesai</label>
                                <input type="datetime-local" name="due_date" id="dueDateInput" class="admin-input w-100 @error('due_date') is-invalid @enderror" value="{{ old('due_date') }}">
                                @error('due_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            @if(!empty($shippingZones))
                                <div class="col-12 col-sm-6 col-md-4 d-none" id="shippingZonePresetBox">
                                    <label for="shippingZonePresetSelect" class="form-label small fw-medium mb-1">Area / Tarif Ongkir</label>
                                    <select id="shippingZonePresetSelect" class="admin-input form-select w-100">
                                        <option value="flat">Tarif Flat (Rp {{ number_format($shippingFlatRate ?? 0, 0, ',', '.') }})</option>
                                        @foreach($shippingZones as $zIdx => $zone)
                                            <option value="{{ $zIdx }}" data-cost="{{ (int) $zone['cost'] }}" data-name="{{ $zone['name'] }}">
                                                {{ $zone['name'] }} (Rp {{ number_format($zone['cost'], 0, ',', '.') }})
                                            </option>
                                        @endforeach
                                        <option value="manual" @selected(old('shipping_cost') !== null)>Tarif Khusus (Input Manual)</option>
                                    </select>
                                    @if(($freeShippingMin ?? 0) > 0)
                                        <div class="form-text mt-1" style="font-size: 0.72rem; color: var(--admin-muted);">
                                            Gratis ongkir otomatis min. Rp {{ number_format($freeShippingMin, 0, ',', '.') }}
                                        </div>
                                    @endif
                                </div>
                            @endif
                            <div class="col-12 col-sm-6 col-md-4 d-none" id="shippingCostBox">
                                <label class="form-label small fw-medium mb-1">Ongkos Kirim (Rp)</label>
                                <input type="number" name="shipping_cost" id="shippingCostInput" class="admin-input tabular-nums w-100 @error('shipping_cost') is-invalid @enderror" min="0" max="1000000000" value="{{ old('shipping_cost', 0) }}">
                                @if(empty($shippingZones) && (($shippingFlatRate ?? 0) > 0 || ($freeShippingMin ?? 0) > 0))
                                    <div class="form-text mt-1" id="shippingPresetHint" style="font-size: 0.72rem; color: var(--admin-muted);">
                                        Flat Rp {{ number_format($shippingFlatRate ?? 0, 0, ',', '.') }}@if(($freeShippingMin ?? 0) > 0), gratis min. Rp {{ number_format($freeShippingMin, 0, ',', '.') }}@endif
                                    </div>
                                @endif
                                @error('shipping_cost')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12 col-md-6 d-none" id="shippingAddressBox">
                                <label class="form-label small fw-medium mb-1">Alamat Pengiriman *</label>
                                <textarea name="shipping_address" id="shippingAddressInput" class="admin-input admin-auto-grow-textarea w-100 @error('shipping_address') is-invalid @enderror" rows="1" placeholder="Alamat lengkap tujuan pengiriman...">{{ old('shipping_address') }}</textarea>
                                @error('shipping_address')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12" id="notesColWrap">
                                <label class="form-label small fw-medium mb-1">Catatan Umum Pesanan</label>
                                <textarea name="notes" id="generalNotesInput" class="admin-input admin-auto-grow-textarea w-100 @error('notes') is-invalid @enderror" rows="1" placeholder="Catatan tambahan pesanan...">{{ old('notes') }}</textarea>
                                @error('notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Card 2: Katalog Produk & Jasa (Tabel + Pagination 5 Item/Halaman + Dropdown Filter 1 Baris) --}}
                <div class="admin-card flex-grow-1 d-flex flex-column">
                    <div class="admin-card-header py-2 px-3">
                        <h2 class="mb-0 fw-semibold" style="font-size: 0.9rem; color: var(--admin-text);">Katalog Produk & Jasa</h2>
                        <span class="small tabular-nums" id="catalogTotalCount" style="color: var(--admin-subtle);">0 item</span>
                    </div>

                    <div class="admin-table-toolbar py-2 px-3">
                        <div class="row g-2 align-items-center">
                            <div class="col-12 col-md-5">
                                <div class="admin-search-wrap">
                                    <i class="bi bi-search admin-search-icon"></i>
                                    <input type="text" id="catalogSearchInput" class="admin-input admin-search-input w-100" placeholder="Cari produk, jasa, atau SKU..." autocomplete="off">
                                </div>
                            </div>
                            <div class="col-6 col-md-4">
                                <select id="catalogCategorySelect" data-searchable-select data-search-placeholder="Cari kategori..." class="admin-input form-select w-100">
                                    <option value="all">Semua Kategori</option>
                                    @foreach($catalogCategories as $catName)
                                        <option value="{{ $catName }}">{{ $catName }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-6 col-md-3">
                                <select id="catalogTypeSelect" class="admin-input form-select w-100">
                                    <option value="all">Semua Tipe</option>
                                    <option value="product">Barang Fisik</option>
                                    <option value="service">Jasa</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive flex-grow-1">
                        <table class="table admin-table align-middle">
                            <thead>
                                <tr>
                                    <th>Produk / Jasa</th>
                                    <th>Tipe & Stok</th>
                                    <th class="text-end">Harga</th>
                                    <th class="text-end" style="width: 108px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="catalogTbody"></tbody>
                        </table>
                    </div>

                    <div class="admin-catalog-footer mt-auto">
                        <span class="small" id="catalogPageInfo" style="color: var(--admin-muted); font-size: 0.76rem;">Menampilkan 0 item</span>
                        <div class="d-flex align-items-center gap-1" id="catalogPagination"></div>
                    </div>
                </div>
            </div>

            {{-- KOLOM KANAN (5 KOL di Desktop XL): RINGKASAN NOTA --}}
            <div class="col-xl-5 d-flex" id="posNotaSection">
                <div class="admin-receipt-card">
                    {{-- Header Nota --}}
                    <div class="admin-receipt-header">
                        <div>
                            <h2 class="mb-0 fw-semibold" style="font-size: 0.92rem; color: var(--admin-text);">Ringkasan Nota</h2>
                            <div class="small" style="color: var(--admin-subtle); font-size: 0.73rem;">Pratinjau pesanan sebelum disimpan</div>
                        </div>
                        <x-admin.badge tone="warning" id="notaItemCountBadge">0 item</x-admin.badge>
                    </div>

                    {{-- Strip Konteks Pelanggan (Ala Nota Asli) --}}
                    <div class="admin-receipt-customer-bar">
                        <div class="d-flex justify-content-between align-items-baseline gap-2">
                            <div class="min-w-0">
                                <span class="fw-semibold" id="notaCustomerName" style="color: var(--admin-text);">Pelanggan belum diisi</span>
                                <span class="mx-1" style="color: var(--admin-border);">&bull;</span>
                                <span id="notaCustomerPhone" style="color: var(--admin-muted);">-</span>
                            </div>
                            <span class="small fw-medium flex-shrink-0" id="notaMetaTag" style="color: var(--admin-muted); font-size: 0.74rem;">Walk-in / Pick Up</span>
                        </div>
                        <div class="mt-1 text-truncate d-none" id="notaAddressWrap" style="color: var(--admin-muted); font-size: 0.74rem;">
                            <i class="bi bi-geo-alt me-1"></i><span id="notaAddressText"></span>
                        </div>
                        <div class="mt-1 d-none" id="notaDueWrap" style="color: var(--admin-muted); font-size: 0.74rem;">
                            <i class="bi bi-clock me-1"></i>Estimasi: <span id="notaDueText"></span>
                        </div>
                        <div class="mt-1 d-none" id="notaNotesWrap" style="color: var(--admin-muted); font-size: 0.74rem;">
                            <i class="bi bi-sticky me-1"></i><span id="notaNotesText"></span>
                        </div>
                    </div>

                    {{-- Daftar Item Pesanan (Flat Hairline Rows + Collapsible Edit Drawer) --}}
                    <div class="admin-receipt-items" id="receiptItemsContainer">
                        <div id="emptyItemsState" class="py-4 text-center small" style="color: var(--admin-subtle);">
                            Belum ada item dipilih. Klik <strong>Tambah</strong> pada tabel katalog di kiri.
                        </div>
                    </div>

                    {{-- Kalkulasi Ledger --}}
                    <div class="admin-receipt-ledger">
                        <div class="admin-ledger-row">
                            <span>Subtotal</span>
                            <span class="fw-medium tabular-nums" id="summarySubtotal" style="color: var(--admin-text);">Rp 0</span>
                        </div>
                        <div class="admin-ledger-row">
                            <label for="discountInput" class="mb-0">Diskon (Rp)</label>
                            <input type="number" name="discount" id="discountInput" class="admin-input tabular-nums admin-ledger-inline-input @error('discount') is-invalid @enderror" min="0" max="1000000000" value="{{ old('discount', 0) }}">
                        </div>
                        @error('discount')<div class="invalid-feedback text-end mb-2">{{ $message }}</div>@enderror
                        <div class="admin-ledger-row mb-0">
                            <span>Ongkos Kirim</span>
                            <span class="fw-medium tabular-nums" id="summaryShipping" style="color: var(--admin-text);">Rp 0</span>
                        </div>

                        <div class="admin-receipt-grand-total">
                            <span class="fw-semibold" style="font-size: 0.92rem;">Total Tagihan</span>
                            <span class="fw-bold tabular-nums" id="summaryTotal" style="font-size: 1.28rem; letter-spacing: -0.02em; color: var(--admin-text);">Rp 0</span>
                        </div>
                    </div>

                    {{-- Band Pembayaran Awal / DP (Warm Linen Separation) --}}
                    <div class="admin-receipt-payment-band">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="admin-section-title mb-0">Pembayaran Awal / DP</span>
                            <div class="d-flex gap-1">
                                <button type="button" class="admin-quick-pay-chip" id="btnPayHalf">DP 50%</button>
                                <button type="button" class="admin-quick-pay-chip" id="btnPayFull">Lunas</button>
                            </div>
                        </div>

                        <input type="hidden" name="initial_payment_method" id="initialPaymentMethodInput" value="{{ old('initial_payment_method', 'cash') }}">
                        <div class="admin-pay-method-group mb-2" id="payMethodGroup">
                            <button type="button" class="admin-pay-method-btn {{ old('initial_payment_method', 'cash') === 'cash' ? 'active' : '' }}" data-pay-method="cash">
                                <i class="bi bi-cash"></i><span>Cash</span>
                            </button>
                            <button type="button" class="admin-pay-method-btn {{ old('initial_payment_method') === 'transfer' ? 'active' : '' }}" data-pay-method="transfer">
                                <i class="bi bi-bank"></i><span>Transfer</span>
                            </button>
                            <button type="button" class="admin-pay-method-btn {{ old('initial_payment_method') === 'qris' ? 'active' : '' }}" data-pay-method="qris">
                                <i class="bi bi-qr-code"></i><span>QRIS</span>
                            </button>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-12 col-sm-6">
                                <label class="form-label mb-1" style="font-size: 0.73rem; color: var(--admin-muted);">Nominal Diterima (Rp)</label>
                                <input type="number" name="initial_payment_amount" id="initialPaymentInput" class="admin-input tabular-nums w-100 @error('initial_payment_amount') is-invalid @enderror" min="0" max="1000000000" value="{{ old('initial_payment_amount', 0) }}">
                                @error('initial_payment_amount')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12 col-sm-6">
                                <label class="form-label mb-1" style="font-size: 0.73rem; color: var(--admin-muted);">Catatan Pembayaran</label>
                                <input type="text" name="initial_payment_notes" class="admin-input w-100 @error('initial_payment_notes') is-invalid @enderror" value="{{ old('initial_payment_notes') }}" placeholder="Contoh: DP 50% BCA">
                                @error('initial_payment_notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center px-2 py-2 rounded mb-3 small fw-semibold" id="remainingBanner" style="background-color: var(--admin-danger-bg); color: var(--admin-danger-text);">
                            <span id="remainingLabelText">Sisa Tagihan</span>
                            <span class="tabular-nums" id="summaryRemaining">Rp 0</span>
                        </div>

                        <button type="submit" class="btn-admin-primary w-100 py-2">
                            <i class="bi bi-check2"></i>
                            <span>Simpan Pesanan</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- Bar Lompat Cepat Ringkasan Nota untuk Layar Tablet & Mobile (< 1200px) --}}
        <div class="admin-pos-mobile-bar d-xl-none d-flex align-items-center justify-content-between gap-2 mt-3" id="posMobileSummaryBar">
            <div class="min-w-0">
                <div style="font-size: 0.72rem; opacity: 0.82;"><span id="posMobileCount">0 item</span> dipilih</div>
                <div class="fw-bold tabular-nums" style="font-size: 1rem;" id="posMobileTotal">Rp 0</div>
            </div>
            <a href="#posNotaSection" class="btn-admin-primary btn-admin-sm text-nowrap">
                <i class="bi bi-receipt"></i>
                <span>Lihat Nota</span>
            </a>
        </div>
    </form>
@endsection

@push('scripts')
<script>
    (function () {
        const catalog = @json($catalogItems);
        const oldItems = @json(old('items', []));
        const shippingFlatRate = {{ (int) ($shippingFlatRate ?? 0) }};
        const freeShippingMin = {{ (int) ($freeShippingMin ?? 0) }};
        let shippingTouchedManually = {{ old('shipping_cost') !== null ? 'true' : 'false' }};
        const PAGE_SIZE = 5;

        let rowIdx = 0;
        let currentPage = 1;
        let activeCategory = 'all';
        let activeType = 'all';

        const catalogSearchInput = document.getElementById('catalogSearchInput');
        const catalogCategorySelect = document.getElementById('catalogCategorySelect');
        const catalogTypeSelect = document.getElementById('catalogTypeSelect');
        const catalogTbody = document.getElementById('catalogTbody');
        const catalogTotalCount = document.getElementById('catalogTotalCount');
        const catalogPageInfo = document.getElementById('catalogPageInfo');
        const catalogPagination = document.getElementById('catalogPagination');

        const receiptItemsContainer = document.getElementById('receiptItemsContainer');
        const emptyItemsState = document.getElementById('emptyItemsState');

        const channelSelect = document.getElementById('channelSelect');
        const customerNameInput = document.getElementById('customerNameInput');
        const customerPhoneInput = document.getElementById('customerPhoneInput');
        const deliverySelect = document.getElementById('deliveryMethodSelect');
        const dueDateInput = document.getElementById('dueDateInput');
        const shippingZonePresetBox = document.getElementById('shippingZonePresetBox');
        const shippingZonePresetSelect = document.getElementById('shippingZonePresetSelect');
        const shippingCostBox = document.getElementById('shippingCostBox');
        const shippingAddressBox = document.getElementById('shippingAddressBox');
        const notesColWrap = document.getElementById('notesColWrap');
        const shippingCostInput = document.getElementById('shippingCostInput');
        const shippingAddressInput = document.getElementById('shippingAddressInput');
        const generalNotesInput = document.getElementById('generalNotesInput');
        const discountInput = document.getElementById('discountInput');
        const initialPaymentInput = document.getElementById('initialPaymentInput');
        const initialPaymentMethodInput = document.getElementById('initialPaymentMethodInput');

        function escapeHtml(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function formatRp(val) {
            return 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.max(0, val));
        }

        function autoGrowTextarea(el) {
            if (!el) return;
            el.style.height = 'auto';
            el.style.height = el.scrollHeight + 'px';
        }

        function renderCatalog() {
            const q = (catalogSearchInput.value || '').trim().toLowerCase();
            const filtered = catalog.filter(item => {
                if (activeCategory !== 'all' && item.kategori !== activeCategory) return false;
                if (activeType !== 'all' && item.type !== activeType) return false;
                if (!q) return true;
                return item.nama_produk.toLowerCase().includes(q)
                    || (item.sku && item.sku.toLowerCase().includes(q))
                    || (item.kategori && item.kategori.toLowerCase().includes(q));
            });

            const totalPages = Math.max(1, Math.ceil(filtered.length / PAGE_SIZE));
            if (currentPage > totalPages) currentPage = totalPages;
            const start = (currentPage - 1) * PAGE_SIZE;
            const pageItems = filtered.slice(start, start + PAGE_SIZE);

            catalogTotalCount.textContent = filtered.length + ' item';
            catalogPageInfo.textContent = filtered.length === 0
                ? '0 item ditemukan'
                : `Menampilkan ${start + 1}–${Math.min(start + PAGE_SIZE, filtered.length)} dari ${filtered.length} item`;

            if (pageItems.length === 0) {
                catalogTbody.innerHTML = '<tr><td colspan="4" class="text-center py-4 small" style="color: var(--admin-subtle);">Produk atau jasa tidak ditemukan.</td></tr>';
            } else {
                catalogTbody.innerHTML = pageItems.map(item => {
                    const outOfStock = item.type === 'product' && Number(item.stock) <= 0;
                    const badge = item.type === 'service'
                        ? '<span class="admin-badge admin-badge-neutral">Jasa</span>'
                        : (outOfStock
                            ? '<span class="admin-badge admin-badge-danger">Stok Habis</span>'
                            : `<span class="admin-badge ${Number(item.stock) <= 5 ? 'admin-badge-danger' : 'admin-badge-warning'}">Stok: ${Number(item.stock)}</span>`);
                    const safeName = escapeHtml(item.nama_produk);
                    const safeMeta = escapeHtml((item.sku ? item.sku + ' • ' : '') + item.kategori);

                    return `
                        <tr>
                            <td>
                                <div class="fw-medium">${safeName}</div>
                                <div class="small" style="color: var(--admin-subtle); font-size: 0.72rem;">${safeMeta}</div>
                            </td>
                            <td>${badge}</td>
                            <td class="text-end fw-semibold tabular-nums text-nowrap">${formatRp(Number(item.harga || 0))}</td>
                            <td class="text-end text-nowrap">
                                <button type="button" class="btn-admin-secondary btn-admin-sm" data-catalog-add="${Number(item.id)}" ${outOfStock ? 'disabled' : ''}>
                                    <i class="bi bi-plus-lg"></i><span>Tambah</span>
                                </button>
                            </td>
                        </tr>
                    `;
                }).join('');
            }

            let pgHtml = `<button type="button" class="admin-pg-btn" data-page="${currentPage - 1}" ${currentPage <= 1 ? 'disabled' : ''} aria-label="Sebelumnya"><i class="bi bi-chevron-left"></i></button>`;
            for (let p = 1; p <= totalPages; p++) {
                pgHtml += `<button type="button" class="admin-pg-btn ${p === currentPage ? 'active' : ''}" data-page="${p}">${p}</button>`;
            }
            pgHtml += `<button type="button" class="admin-pg-btn" data-page="${currentPage + 1}" ${currentPage >= totalPages ? 'disabled' : ''} aria-label="Berikutnya"><i class="bi bi-chevron-right"></i></button>`;
            catalogPagination.innerHTML = pgHtml;
        }

        function addOrIncrementItem(item, preset) {
            if (item.type === 'product' && Number(item.stock) <= 0 && !preset) {
                return;
            }

            // Gabungkan qty barang fisik yang sama (hingga batas stok), kecuali saat restore old()
            if (!preset && item.type === 'product') {
                const existingLine = receiptItemsContainer.querySelector(`.admin-receipt-line[data-produk-id="${Number(item.id)}"]`);
                if (existingLine) {
                    const qtyInput = existingLine.querySelector('.row-qty');
                    const curQty = parseInt(qtyInput.value || 1, 10);
                    const maxStock = Number(item.stock);
                    if (curQty < maxStock) {
                        qtyInput.value = curQty + 1;
                        syncLineView(existingLine, item);
                        recalc();
                    }
                    existingLine.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                    return;
                }
            }

            emptyItemsState.classList.add('d-none');
            const idx = rowIdx++;
            const isProduct = item.type === 'product';
            const unitHarga = preset && preset.unit_price !== undefined && preset.unit_price !== null
                ? Number(preset.unit_price)
                : Number(item.harga || 0);
            const initQty = preset && preset.quantity ? Number(preset.quantity) : 1;
            const initNotes = preset && preset.notes ? escapeHtml(preset.notes) : '';
            const safeName = escapeHtml(item.nama_produk);
            const unitLabel = isProduct ? 'pcs' : 'satuan';
            const maxAttr = isProduct ? `max="${Number(item.stock)}"` : '';

            const line = document.createElement('div');
            line.className = 'admin-receipt-line';
            line.dataset.produkId = Number(item.id);
            line.dataset.itemType = item.type;
            line.dataset.unitLabel = unitLabel;
            line.dataset.maxStock = Number(item.stock);

            line.innerHTML = `
                <input type="hidden" name="items[${idx}][produk_id]" value="${Number(item.id)}">

                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div class="fw-semibold" style="font-size: 0.85rem; color: var(--admin-text); line-height: 1.35;">${safeName}</div>
                    <div class="d-inline-flex align-items-center gap-1 flex-shrink-0">
                        <button type="button" class="admin-receipt-icon-btn toggle-edit-drawer" title="${isProduct ? 'Tambah / ubah catatan' : 'Ubah harga / catatan'}">
                            <i class="bi bi-pencil-square"></i>
                        </button>
                        <button type="button" class="admin-receipt-icon-btn danger remove-row" title="Hapus item" aria-label="Hapus item">
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                </div>

                <div class="admin-receipt-meta-row">
                    <span class="tabular-nums meta-unit-price">${formatRp(unitHarga)} / ${unitLabel}</span>
                    <span class="meta-note-sep ${initNotes ? '' : 'd-none'}" style="color: var(--admin-border);">&bull;</span>
                    <span class="text-truncate meta-note-text ${initNotes ? '' : 'd-none'}" style="color: var(--admin-subtle);">${initNotes}</span>
                </div>

                <div class="admin-receipt-bottom-row">
                    <div class="admin-receipt-stepper">
                        <button type="button" class="qty-dec" aria-label="Kurangi">-</button>
                        <input type="number" name="items[${idx}][quantity]" class="tabular-nums row-qty" min="1" ${maxAttr} value="${initQty}" required>
                        <button type="button" class="qty-inc" aria-label="Tambah">+</button>
                    </div>
                    <div class="fw-bold tabular-nums row-subtotal" style="font-size: 0.9rem; color: var(--admin-text);">${formatRp(unitHarga * initQty)}</div>
                </div>

                <div class="admin-receipt-edit-drawer d-none">
                    <div class="row g-2">
                        ${isProduct ? `
                            <input type="hidden" name="items[${idx}][unit_price]" class="row-price" value="${unitHarga}">
                            <div class="col-12">
                                <label class="form-label mb-1" style="font-size: 0.72rem; color: var(--admin-muted);">Catatan Item (Opsional)</label>
                                <input type="text" name="items[${idx}][notes]" class="admin-input w-100 row-notes" style="padding: 0.35rem 0.6rem; font-size: 0.78rem;" value="${initNotes}" placeholder="Catatan tambahan item...">
                            </div>
                        ` : `
                            <div class="col-5">
                                <label class="form-label mb-1" style="font-size: 0.72rem; color: var(--admin-muted);">Harga Satuan (Rp)</label>
                                <input type="number" name="items[${idx}][unit_price]" class="admin-input tabular-nums w-100 row-price" style="padding: 0.35rem 0.6rem; font-size: 0.78rem;" min="0" value="${unitHarga}" required>
                            </div>
                            <div class="col-7">
                                <label class="form-label mb-1" style="font-size: 0.72rem; color: var(--admin-muted);">Catatan / Spesifikasi</label>
                                <input type="text" name="items[${idx}][notes]" class="admin-input w-100 row-notes" style="padding: 0.35rem 0.6rem; font-size: 0.78rem;" value="${initNotes}" placeholder="Contoh: 4x1m mata ayam">
                            </div>
                        `}
                    </div>
                    <div class="text-end mt-2">
                        <button type="button" class="btn-admin-secondary btn-admin-sm close-edit-drawer">
                            <i class="bi bi-check2"></i><span>Selesai</span>
                        </button>
                    </div>
                </div>
            `;

            receiptItemsContainer.appendChild(line);

            const qtyInput = line.querySelector('.row-qty');
            const decBtn = line.querySelector('.qty-dec');
            const incBtn = line.querySelector('.qty-inc');
            const priceInput = line.querySelector('.row-price');
            const notesInput = line.querySelector('.row-notes');
            const drawer = line.querySelector('.admin-receipt-edit-drawer');
            const toggleBtn = line.querySelector('.toggle-edit-drawer');

            function syncDecState() {
                decBtn.disabled = parseInt(qtyInput.value || 1, 10) <= 1;
            }

            decBtn.addEventListener('click', () => {
                qtyInput.value = Math.max(1, parseInt(qtyInput.value || 1, 10) - 1);
                syncDecState();
                syncLineView(line);
                recalc();
            });

            incBtn.addEventListener('click', () => {
                const next = parseInt(qtyInput.value || 1, 10) + 1;
                qtyInput.value = isProduct ? Math.min(Number(item.stock), next) : next;
                syncDecState();
                syncLineView(line);
                recalc();
            });

            qtyInput.addEventListener('input', () => {
                syncDecState();
                syncLineView(line);
                recalc();
            });

            priceInput.addEventListener('input', () => {
                syncLineView(line);
                recalc();
            });

            notesInput.addEventListener('input', () => {
                syncLineView(line);
            });

            toggleBtn.addEventListener('click', () => {
                const isOpen = !drawer.classList.contains('d-none');
                drawer.classList.toggle('d-none', isOpen);
                toggleBtn.classList.toggle('active', !isOpen);
            });

            line.querySelector('.close-edit-drawer').addEventListener('click', () => {
                drawer.classList.add('d-none');
                toggleBtn.classList.remove('active');
            });

            line.querySelector('.remove-row').addEventListener('click', () => {
                line.remove();
                if (receiptItemsContainer.querySelectorAll('.admin-receipt-line').length === 0) {
                    emptyItemsState.classList.remove('d-none');
                }
                recalc();
            });

            syncDecState();
            recalc();
        }

        function syncLineView(line) {
            const price = Math.max(0, parseInt(line.querySelector('.row-price').value || 0, 10));
            const qty = Math.max(1, parseInt(line.querySelector('.row-qty').value || 1, 10));
            const notes = (line.querySelector('.row-notes').value || '').trim();
            const unitLabel = line.dataset.unitLabel || 'pcs';

            line.querySelector('.meta-unit-price').textContent = `${formatRp(price)} / ${unitLabel}`;
            line.querySelector('.row-subtotal').textContent = formatRp(price * qty);

            const sep = line.querySelector('.meta-note-sep');
            const noteEl = line.querySelector('.meta-note-text');
            if (notes) {
                noteEl.textContent = notes;
                sep.classList.remove('d-none');
                noteEl.classList.remove('d-none');
            } else {
                sep.classList.add('d-none');
                noteEl.classList.add('d-none');
            }
        }

        function syncNotaCustomer() {
            const nameVal = (customerNameInput.value || '').trim();
            const phoneVal = (customerPhoneInput.value || '').trim();
            const chLabel = channelSelect.value === 'whatsapp' ? 'WhatsApp' : 'Walk-in';
            const isDelivery = deliverySelect.value === 'delivery';
            const addrVal = (shippingAddressInput.value || '').trim();
            const dueVal = (dueDateInput.value || '').trim();
            const notesVal = (generalNotesInput.value || '').trim();

            document.getElementById('notaCustomerName').textContent = nameVal || 'Pelanggan belum diisi';
            document.getElementById('notaCustomerPhone').textContent = phoneVal || '-';
            document.getElementById('notaMetaTag').textContent = `${chLabel} / ${isDelivery ? 'Diantar' : 'Pick Up'}`;

            const addrWrap = document.getElementById('notaAddressWrap');
            if (isDelivery && addrVal) {
                document.getElementById('notaAddressText').textContent = addrVal;
                addrWrap.classList.remove('d-none');
            } else {
                addrWrap.classList.add('d-none');
            }

            const dueWrap = document.getElementById('notaDueWrap');
            if (dueVal) {
                document.getElementById('notaDueText').textContent = dueVal.replace('T', ' ');
                dueWrap.classList.remove('d-none');
            } else {
                dueWrap.classList.add('d-none');
            }

            const notesWrap = document.getElementById('notaNotesWrap');
            if (notesVal) {
                document.getElementById('notaNotesText').textContent = notesVal;
                notesWrap.classList.remove('d-none');
            } else {
                notesWrap.classList.add('d-none');
            }
        }

        function recalc() {
            let subtotal = 0;
            const lines = receiptItemsContainer.querySelectorAll('.admin-receipt-line');
            lines.forEach(line => {
                const price = Math.max(0, parseInt(line.querySelector('.row-price').value || 0, 10));
                const qty = Math.max(1, parseInt(line.querySelector('.row-qty').value || 1, 10));
                subtotal += price * qty;
            });

            document.getElementById('notaItemCountBadge').textContent = lines.length + ' item';

            const discount = Math.max(0, parseInt(discountInput.value || 0, 10));
            const isDelivery = deliverySelect.value === 'delivery';
            if (isDelivery) {
                applyAutoShippingPreset(subtotal);
            }
            const shipping = isDelivery ? Math.max(0, parseInt(shippingCostInput.value || 0, 10)) : 0;
            const total = Math.max(0, subtotal - discount + shipping);
            const paid = Math.max(0, parseInt(initialPaymentInput.value || 0, 10));
            const remaining = Math.max(0, total - paid);

            document.getElementById('summarySubtotal').textContent = formatRp(subtotal);
            document.getElementById('summaryShipping').textContent = formatRp(shipping);
            document.getElementById('summaryTotal').textContent = formatRp(total);
            document.getElementById('summaryRemaining').textContent = formatRp(remaining);

            const mobileCount = document.getElementById('posMobileCount');
            const mobileTotal = document.getElementById('posMobileTotal');
            if (mobileCount) mobileCount.textContent = lines.length + ' item';
            if (mobileTotal) mobileTotal.textContent = formatRp(total);

            const banner = document.getElementById('remainingBanner');
            const labelText = document.getElementById('remainingLabelText');
            if (total > 0 && remaining === 0) {
                banner.style.backgroundColor = 'var(--admin-success-bg)';
                banner.style.color = 'var(--admin-success-text)';
                labelText.textContent = 'Status Pembayaran (Lunas)';
            } else {
                banner.style.backgroundColor = 'var(--admin-danger-bg)';
                banner.style.color = 'var(--admin-danger-text)';
                labelText.textContent = 'Sisa Tagihan';
            }

            return total;
        }

        function computeCurrentItemsSubtotal() {
            let sub = 0;
            receiptItemsContainer.querySelectorAll('.admin-receipt-line').forEach(line => {
                const qty = Math.max(1, parseInt(line.querySelector('.row-qty').value || 1, 10));
                const price = Math.max(0, parseInt(line.querySelector('.row-price').value || 0, 10));
                sub += qty * price;
            });
            return sub;
        }

        function applyAutoShippingPreset(subtotal) {
            if (deliverySelect.value !== 'delivery' || shippingTouchedManually) {
                return;
            }
            if (shippingZonePresetSelect && shippingZonePresetSelect.value === 'manual') {
                return;
            }
            if (freeShippingMin > 0 && subtotal >= freeShippingMin) {
                shippingCostInput.value = 0;
                return;
            }
            if (shippingZonePresetSelect && shippingZonePresetSelect.value !== '' && shippingZonePresetSelect.value !== 'flat') {
                const opt = shippingZonePresetSelect.options[shippingZonePresetSelect.selectedIndex];
                shippingCostInput.value = Math.max(0, parseInt(opt?.dataset?.cost || 0, 10));
                return;
            }
            shippingCostInput.value = shippingFlatRate;
        }

        function syncShippingBoxVisibility(isDelivery) {
            const hasPresets = Boolean(shippingZonePresetSelect);
            const isManualPreset = hasPresets && shippingZonePresetSelect.value === 'manual';
            const showManualInput = isDelivery && (!hasPresets || isManualPreset);
            shippingCostBox.classList.toggle('d-none', !showManualInput);
        }

        function toggleDelivery() {
            const isDelivery = deliverySelect.value === 'delivery';
            if (shippingZonePresetBox) {
                shippingZonePresetBox.classList.toggle('d-none', !isDelivery);
            }
            syncShippingBoxVisibility(isDelivery);
            shippingAddressBox.classList.toggle('d-none', !isDelivery);
            notesColWrap.classList.toggle('col-md-6', isDelivery);
            notesColWrap.classList.toggle('col-12', !isDelivery);
            shippingAddressInput.required = isDelivery;
            if (isDelivery) {
                applyAutoShippingPreset(computeCurrentItemsSubtotal());
                autoGrowTextarea(shippingAddressInput);
            }
            syncNotaCustomer();
            recalc();
        }

        // Catalog table & pagination events
        document.addEventListener('click', (e) => {
            const addBtn = e.target.closest('[data-catalog-add]');
            if (addBtn && !addBtn.disabled) {
                const id = Number(addBtn.getAttribute('data-catalog-add'));
                const item = catalog.find(p => Number(p.id) === id);
                if (item) addOrIncrementItem(item);
            }

            const pgBtn = e.target.closest('#catalogPagination [data-page]');
            if (pgBtn && !pgBtn.disabled) {
                currentPage = Number(pgBtn.getAttribute('data-page'));
                renderCatalog();
            }

            const methodBtn = e.target.closest('#payMethodGroup [data-pay-method]');
            if (methodBtn) {
                document.querySelectorAll('#payMethodGroup .admin-pay-method-btn').forEach(b => b.classList.remove('active'));
                methodBtn.classList.add('active');
                initialPaymentMethodInput.value = methodBtn.getAttribute('data-pay-method');
            }
        });

        catalogSearchInput.addEventListener('input', () => {
            currentPage = 1;
            renderCatalog();
        });

        catalogCategorySelect.addEventListener('change', function () {
            activeCategory = this.value || 'all';
            currentPage = 1;
            renderCatalog();
        });

        catalogTypeSelect.addEventListener('change', function () {
            activeType = this.value || 'all';
            currentPage = 1;
            renderCatalog();
        });

        document.querySelectorAll('.admin-auto-grow-textarea').forEach(ta => {
            ta.addEventListener('input', () => autoGrowTextarea(ta));
            autoGrowTextarea(ta);
        });

        [channelSelect, customerNameInput, customerPhoneInput, dueDateInput, shippingAddressInput, generalNotesInput]
            .forEach(el => {
                if (el) {
                    el.addEventListener('input', syncNotaCustomer);
                    el.addEventListener('change', syncNotaCustomer);
                }
            });

        deliverySelect.addEventListener('change', toggleDelivery);
        if (shippingZonePresetSelect) {
            shippingZonePresetSelect.addEventListener('change', () => {
                const isManual = shippingZonePresetSelect.value === 'manual';
                shippingTouchedManually = isManual;
                syncShippingBoxVisibility(deliverySelect.value === 'delivery');
                if (!isManual) {
                    applyAutoShippingPreset(computeCurrentItemsSubtotal());
                } else {
                    shippingCostInput.focus();
                }
                recalc();
            });
        }
        shippingCostInput.addEventListener('input', () => {
            shippingTouchedManually = true;
            recalc();
        });
        discountInput.addEventListener('input', recalc);
        initialPaymentInput.addEventListener('input', recalc);

        document.getElementById('btnPayHalf').addEventListener('click', () => {
            initialPaymentInput.value = Math.round(recalc() / 2);
            recalc();
        });

        document.getElementById('btnPayFull').addEventListener('click', () => {
            initialPaymentInput.value = recalc();
            recalc();
        });

        // Validasi pra-submit pada form POS
        const posOrderForm = document.getElementById('posOrderForm');
        const clientErrorBox = document.getElementById('posClientErrorBox');
        const clientErrorText = document.getElementById('posClientErrorText');

        function showClientError(msg, focusEl) {
            clientErrorText.textContent = msg;
            clientErrorBox.classList.remove('d-none');
            clientErrorBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
            if (focusEl) focusEl.focus();
        }

        posOrderForm.addEventListener('submit', (e) => {
            clientErrorBox.classList.add('d-none');
            const lines = receiptItemsContainer.querySelectorAll('.admin-receipt-line');
            if (lines.length === 0) {
                e.preventDefault();
                showClientError('Tambahkan minimal 1 item pesanan dari katalog terlebih dahulu.', catalogSearchInput);
                return;
            }

            const phone = (customerPhoneInput.value || '').trim();
            if (phone !== '' && !/^[0-9]{8,15}$/.test(phone)) {
                e.preventDefault();
                showClientError('No. WhatsApp / HP harus berupa angka saja (8–15 digit).', customerPhoneInput);
                return;
            }

            const total = recalc();
            const paid = Math.max(0, parseInt(initialPaymentInput.value || 0, 10));
            if (paid > total) {
                e.preventDefault();
                showClientError('Nominal pembayaran awal / DP tidak boleh melebihi total tagihan.', initialPaymentInput);
            }
        });

        // Restore old items jika validasi gagal
        if (Array.isArray(oldItems) && oldItems.length > 0) {
            oldItems.forEach(oldRow => {
                const item = catalog.find(p => Number(p.id) === Number(oldRow.produk_id));
                if (item) addOrIncrementItem(item, oldRow);
            });
        }

        renderCatalog();
        toggleDelivery();
        syncNotaCustomer();
        recalc();
    })();
</script>
@endpush
