@extends('layouts.app')

@section('title', 'Input Pesanan Baru (POS)')

@section('content')
    <x-admin.page-header
        title="Input Pesanan Manual (POS / Job Ticket)"
        subtitle="Catat pesanan walk-in atau WhatsApp dengan DP dan pemotongan stok otomatis"
        :backUrl="route('admin.orders.index')" />

    @if($errors->any())
        <div class="alert alert-danger py-2 small mb-3">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('admin.orders.store') }}" method="POST" id="posOrderForm">
        @csrf
        <div class="row g-4 align-items-start">
            {{-- Kolom Kiri: Cari Item & Keranjang POS --}}
            <div class="col-lg-8 d-flex flex-column gap-4">
                <x-admin.card title="1. Tambah Barang / Jasa" class="admin-card-overflow">
                    <div class="position-relative">
                        <div class="admin-search-wrap">
                            <i class="bi bi-search admin-search-icon"></i>
                            <input type="text" id="productSearchInput" class="admin-input admin-search-input w-100" placeholder="Ketik Nama Produk / Jasa atau SKU untuk menambahkan..." autocomplete="off">
                        </div>
                        <div id="productSearchResults" class="list-group position-absolute w-100 mt-1 admin-search-results" style="display: none;"></div>
                    </div>
                </x-admin.card>

                <x-admin.card title="Daftar Item Pesanan" :noPadding="true">
                    <div class="table-responsive">
                        <table class="table admin-table align-middle" id="posItemsTable">
                            <thead>
                                <tr>
                                    <th>Item</th>
                                    <th style="width: 140px;">Harga Satuan</th>
                                    <th style="width: 100px;">Qty</th>
                                    <th class="text-end" style="width: 130px;">Subtotal</th>
                                    <th style="width: 50px;"></th>
                                </tr>
                            </thead>
                            <tbody id="posItemsBody">
                                <tr id="emptyItemsRow">
                                    <td colspan="5" class="text-center py-4" style="color: var(--admin-muted);">
                                        Belum ada item dipilih. Cari produk atau jasa di atas.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </x-admin.card>

                <x-admin.card title="2. Data Pelanggan & Pengambilan">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-medium mb-1">Sumber Pesanan</label>
                            <select name="channel" class="admin-input form-select w-100" required>
                                <option value="walk_in" @selected(old('channel', 'walk_in') === 'walk_in')>Walk-in (Datang ke Toko)</option>
                                <option value="whatsapp" @selected(old('channel') === 'whatsapp')>WhatsApp</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-medium mb-1">Nama Pelanggan *</label>
                            <input type="text" name="customer_name" class="admin-input w-100" value="{{ old('customer_name') }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-medium mb-1">No. WhatsApp / HP</label>
                            <input type="text" name="customer_phone" class="admin-input w-100" value="{{ old('customer_phone') }}" placeholder="08xxxxxxxxxx">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-medium mb-1">Metode Pengambilan</label>
                            <select name="delivery_method" id="deliveryMethodSelect" class="admin-input form-select w-100" required>
                                <option value="pickup" @selected(old('delivery_method', 'pickup') === 'pickup')>Pick Up di Toko</option>
                                <option value="delivery" @selected(old('delivery_method') === 'delivery')>Diantar</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-medium mb-1">Estimasi Selesai</label>
                            <input type="datetime-local" name="due_date" class="admin-input w-100" value="{{ old('due_date') }}">
                        </div>
                        <div class="col-md-4" id="shippingCostBox" style="display: none;">
                            <label class="form-label small fw-medium mb-1">Ongkos Kirim (Rp)</label>
                            <input type="number" name="shipping_cost" id="shippingCostInput" class="admin-input tabular-nums w-100" min="0" value="{{ old('shipping_cost', 0) }}">
                        </div>
                        <div class="col-12" id="shippingAddressBox" style="display: none;">
                            <label class="form-label small fw-medium mb-1">Alamat Pengiriman *</label>
                            <textarea name="shipping_address" class="admin-input w-100" rows="2">{{ old('shipping_address') }}</textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-medium mb-1">Catatan Umum Pesanan</label>
                            <textarea name="notes" class="admin-input w-100" rows="2" placeholder="Catatan tambahan...">{{ old('notes') }}</textarea>
                        </div>
                    </div>
                </x-admin.card>
            </div>

            {{-- Kolom Kanan: Ringkasan Tagihan & DP Awal --}}
            <div class="col-lg-4">
                <x-admin.card title="Ringkasan & Pembayaran" class="sticky-top" style="top: 20px;">
                    <div class="d-flex justify-content-between small mb-2">
                        <span style="color: var(--admin-muted);">Subtotal</span>
                        <span class="fw-semibold tabular-nums" id="summarySubtotal">Rp 0</span>
                    </div>

                    <div class="mb-2">
                        <label class="form-label small fw-medium mb-1">Diskon (Rp)</label>
                        <input type="number" name="discount" id="discountInput" class="admin-input tabular-nums w-100" min="0" value="{{ old('discount', 0) }}">
                    </div>

                    <div class="d-flex justify-content-between small mb-2">
                        <span style="color: var(--admin-muted);">Ongkos Kirim</span>
                        <span class="tabular-nums" id="summaryShipping">Rp 0</span>
                    </div>

                    <div class="d-flex justify-content-between fw-semibold border-top pt-2 mb-3" style="border-color: var(--admin-border) !important; font-size: 1rem;">
                        <span>Total Tagihan</span>
                        <span class="tabular-nums" id="summaryTotal">Rp 0</span>
                    </div>

                    <div class="admin-section-divider">
                        <div class="admin-section-title">Pembayaran Awal / DP (Opsional)</div>
                        <div class="mb-2">
                            <label class="form-label small fw-medium mb-1">Nominal Diterima (Rp)</label>
                            <input type="number" name="initial_payment_amount" id="initialPaymentInput" class="admin-input tabular-nums w-100" min="0" value="{{ old('initial_payment_amount', 0) }}">
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-medium mb-1">Metode Bayar</label>
                            <select name="initial_payment_method" class="admin-input form-select w-100">
                                <option value="cash">Cash / Tunai</option>
                                <option value="transfer">Transfer Bank</option>
                                <option value="qris">QRIS</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-medium mb-1">Catatan Pembayaran</label>
                            <input type="text" name="initial_payment_notes" class="admin-input w-100" placeholder="Contoh: DP 50% BCA">
                        </div>
                    </div>

                    <div class="d-flex justify-content-between fw-semibold p-2 rounded mb-3 small" style="background-color: var(--admin-danger-bg); color: var(--admin-danger-text);">
                        <span>Sisa Tagihan</span>
                        <span class="tabular-nums" id="summaryRemaining">Rp 0</span>
                    </div>

                    <button type="submit" class="btn-admin-primary w-100 py-2">
                        <i class="bi bi-check2"></i>
                        <span>Simpan Pesanan</span>
                    </button>
                </x-admin.card>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
<script>
    (function () {
        const catalog = @json($catalogItems);

        let rowIdx = 0;
        const searchInput = document.getElementById('productSearchInput');
        const resultsBox = document.getElementById('productSearchResults');
        const tbody = document.getElementById('posItemsBody');
        const emptyRow = document.getElementById('emptyItemsRow');
        const deliverySelect = document.getElementById('deliveryMethodSelect');
        const shippingCostBox = document.getElementById('shippingCostBox');
        const shippingAddressBox = document.getElementById('shippingAddressBox');
        const shippingCostInput = document.getElementById('shippingCostInput');
        const discountInput = document.getElementById('discountInput');
        const initialPaymentInput = document.getElementById('initialPaymentInput');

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

        function renderSearch(term) {
            const q = term.trim().toLowerCase();
            const matches = catalog.filter(item =>
                item.nama_produk.toLowerCase().includes(q) ||
                (item.sku && item.sku.toLowerCase().includes(q))
            ).slice(0, 12);

            resultsBox.innerHTML = '';
            if (matches.length === 0) {
                resultsBox.innerHTML = '<div class="list-group-item text-muted small">Item tidak ditemukan.</div>';
            } else {
                matches.forEach(item => {
                    const outOfStock = item.type === 'product' && Number(item.stock) <= 0;
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.disabled = outOfStock;
                    btn.className = 'list-group-item list-group-item-action d-flex justify-content-between align-items-center' + (outOfStock ? ' opacity-75' : '');
                    const badge = item.type === 'service'
                        ? '<span class="admin-badge admin-badge-neutral">Jasa</span>'
                        : (outOfStock
                            ? '<span class="admin-badge admin-badge-danger">Stok Habis</span>'
                            : `<span class="admin-badge admin-badge-warning">Stok: ${Number(item.stock)}</span>`);
                    const safeName = escapeHtml(item.nama_produk);
                    const safeMeta = escapeHtml(item.sku || item.kategori || '');
                    btn.innerHTML = `<div><div class="fw-semibold">${safeName}</div><small class="text-muted">${safeMeta}</small></div><div class="text-end">${badge}<div class="small fw-semibold tabular-nums mt-1">${formatRp(Number(item.harga || 0))}</div></div>`;
                    if (!outOfStock) {
                        btn.addEventListener('click', () => {
                            addRow(item);
                            searchInput.value = '';
                            resultsBox.style.display = 'none';
                        });
                    }
                    resultsBox.appendChild(btn);
                });
            }
            resultsBox.style.display = 'block';
        }

        function addRow(item) {
            emptyRow.style.display = 'none';
            const idx = rowIdx++;
            const tr = document.createElement('tr');
            const isProduct = item.type === 'product';
            const unitHarga = Number(item.harga || 0);
            const safeName = escapeHtml(item.nama_produk);
            tr.innerHTML = `
                <td>
                    <input type="hidden" name="items[${idx}][produk_id]" value="${Number(item.id)}">
                    <div class="fw-medium">${safeName}</div>
                    <div class="small text-muted mb-1">${isProduct ? 'Barang Fisik (Stok: ' + Number(item.stock) + ')' : 'Jasa (Harga dapat disesuaikan)'}</div>
                    <input type="text" name="items[${idx}][notes]" class="admin-input w-100" placeholder="Catatan/spesifikasi item (opsional)">
                </td>
                <td>
                    <input type="number" name="items[${idx}][unit_price]" class="admin-input tabular-nums w-100 row-price" min="0" value="${unitHarga}" ${isProduct ? 'readonly' : ''} required>
                </td>
                <td>
                    <input type="number" name="items[${idx}][quantity]" class="admin-input tabular-nums w-100 row-qty" min="1" ${isProduct ? 'max="' + Number(item.stock) + '"' : ''} value="1" required>
                </td>
                <td class="text-end fw-semibold tabular-nums row-subtotal">${formatRp(unitHarga)}</td>
                <td class="text-end">
                    <button type="button" class="btn-admin-danger btn-admin-sm remove-row" aria-label="Hapus item"><i class="bi bi-trash"></i></button>
                </td>
            `;
            tbody.appendChild(tr);
            tr.querySelector('.row-price').addEventListener('input', recalc);
            tr.querySelector('.row-qty').addEventListener('input', recalc);
            tr.querySelector('.remove-row').addEventListener('click', () => {
                tr.remove();
                if (tbody.querySelectorAll('tr:not(#emptyItemsRow)').length === 0) {
                    emptyRow.style.display = '';
                }
                recalc();
            });
            recalc();
        }

        function recalc() {
            let subtotal = 0;
            tbody.querySelectorAll('tr:not(#emptyItemsRow)').forEach(tr => {
                const price = parseInt(tr.querySelector('.row-price').value || 0, 10);
                const qty = parseInt(tr.querySelector('.row-qty').value || 0, 10);
                const line = Math.max(0, price * qty);
                tr.querySelector('.row-subtotal').textContent = formatRp(line);
                subtotal += line;
            });

            const discount = parseInt(discountInput.value || 0, 10);
            const isDelivery = deliverySelect.value === 'delivery';
            const shipping = isDelivery ? parseInt(shippingCostInput.value || 0, 10) : 0;
            const total = Math.max(0, subtotal - discount + shipping);
            const paid = parseInt(initialPaymentInput.value || 0, 10);
            const remaining = Math.max(0, total - paid);

            document.getElementById('summarySubtotal').textContent = formatRp(subtotal);
            document.getElementById('summaryShipping').textContent = formatRp(shipping);
            document.getElementById('summaryTotal').textContent = formatRp(total);
            document.getElementById('summaryRemaining').textContent = formatRp(remaining);
        }

        function toggleDelivery() {
            const isDelivery = deliverySelect.value === 'delivery';
            shippingCostBox.style.display = isDelivery ? '' : 'none';
            shippingAddressBox.style.display = isDelivery ? '' : 'none';
            recalc();
        }

        searchInput.addEventListener('focus', () => renderSearch(searchInput.value));
        searchInput.addEventListener('input', () => renderSearch(searchInput.value));
        document.addEventListener('click', (e) => {
            if (!searchInput.contains(e.target) && !resultsBox.contains(e.target)) {
                resultsBox.style.display = 'none';
            }
        });

        deliverySelect.addEventListener('change', toggleDelivery);
        shippingCostInput.addEventListener('input', recalc);
        discountInput.addEventListener('input', recalc);
        initialPaymentInput.addEventListener('input', recalc);
        toggleDelivery();
    })();
</script>
@endpush
