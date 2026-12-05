@extends('layouts.app')

@section('title', 'Input Pesanan Baru (POS)')

@section('content')
<div class="py-2">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="mb-0">Input Pesanan Manual (POS / Job Ticket)</h3>
        <a href="{{ route('admin.orders.index') }}" class="btn btn-outline-secondary">Kembali</a>
    </div>

    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('admin.orders.store') }}" method="POST" id="posOrderForm">
        @csrf
        <div class="row g-3">
            {{-- Kolom Kiri: Cari Item & Keranjang POS --}}
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm p-3 mb-3">
                    <h5 class="fw-bold mb-2">1. Tambah Barang / Jasa</h5>
                    <div class="position-relative">
                        <input type="text" id="productSearchInput" class="form-control" placeholder="Ketik Nama Produk / Jasa atau SKU untuk menambahkan..." autocomplete="off">
                        <div id="productSearchResults" class="list-group position-absolute w-100 shadow mt-1" style="z-index: 1050; max-height: 260px; overflow-y: auto; display: none;"></div>
                    </div>
                </div>

                <div class="card border-0 shadow-sm p-3 mb-3">
                    <h5 class="fw-bold mb-3">Daftar Item Pesanan</h5>
                    <div class="table-responsive">
                        <table class="table align-middle" id="posItemsTable">
                            <thead class="table-light">
                                <tr>
                                    <th>Item</th>
                                    <th style="width: 140px;">Harga Satuan</th>
                                    <th style="width: 100px;">Qty</th>
                                    <th style="width: 130px;">Subtotal</th>
                                    <th style="width: 50px;"></th>
                                </tr>
                            </thead>
                            <tbody id="posItemsBody">
                                <tr id="emptyItemsRow">
                                    <td colspan="5" class="text-center text-muted py-4">Belum ada item dipilih. Cari produk/jasa di atas.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card border-0 shadow-sm p-3">
                    <h5 class="fw-bold mb-3">2. Data Pelanggan &amp; Pengambilan</h5>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label small">Sumber Pesanan</label>
                            <select name="channel" class="form-select" required>
                                <option value="walk_in" @selected(old('channel', 'walk_in') === 'walk_in')>Walk-in (Datang ke Toko)</option>
                                <option value="whatsapp" @selected(old('channel') === 'whatsapp')>WhatsApp</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small">Nama Pelanggan *</label>
                            <input type="text" name="customer_name" class="form-control" value="{{ old('customer_name') }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small">No. WhatsApp / HP</label>
                            <input type="text" name="customer_phone" class="form-control" value="{{ old('customer_phone') }}" placeholder="08xxxxxxxxxx">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small">Metode Pengambilan</label>
                            <select name="delivery_method" id="deliveryMethodSelect" class="form-select" required>
                                <option value="pickup" @selected(old('delivery_method', 'pickup') === 'pickup')>Pick Up di Toko</option>
                                <option value="delivery" @selected(old('delivery_method') === 'delivery')>Diantar</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small">Estimasi Selesai</label>
                            <input type="datetime-local" name="due_date" class="form-control" value="{{ old('due_date') }}">
                        </div>
                        <div class="col-md-4" id="shippingCostBox" style="display: none;">
                            <label class="form-label small">Ongkos Kirim (Rp)</label>
                            <input type="number" name="shipping_cost" id="shippingCostInput" class="form-control" min="0" value="{{ old('shipping_cost', 0) }}">
                        </div>
                        <div class="col-12" id="shippingAddressBox" style="display: none;">
                            <label class="form-label small">Alamat Pengiriman *</label>
                            <textarea name="shipping_address" class="form-control" rows="2">{{ old('shipping_address') }}</textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label small">Catatan Umum Pesanan</label>
                            <textarea name="notes" class="form-control" rows="2" placeholder="Catatan tambahan...">{{ old('notes') }}</textarea>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Kolom Kanan: Ringkasan Tagihan & DP Awal --}}
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm p-3 sticky-top" style="top: 20px;">
                    <h5 class="fw-bold mb-3">Ringkasan &amp; Pembayaran</h5>

                    <div class="d-flex justify-content-between mb-2">
                        <span>Subtotal</span>
                        <span class="fw-semibold" id="summarySubtotal">Rp 0</span>
                    </div>

                    <div class="mb-2">
                        <label class="form-label small mb-1">Diskon (Rp)</label>
                        <input type="number" name="discount" id="discountInput" class="form-control form-control-sm" min="0" value="{{ old('discount', 0) }}">
                    </div>

                    <div class="d-flex justify-content-between mb-2">
                        <span>Ongkos Kirim</span>
                        <span id="summaryShipping">Rp 0</span>
                    </div>

                    <div class="d-flex justify-content-between fs-5 fw-bold border-top pt-2 mb-3">
                        <span>Total Tagihan</span>
                        <span id="summaryTotal">Rp 0</span>
                    </div>

                    <hr>
                    <h6 class="fw-bold mb-2">Pembayaran Awal / DP (Opsional)</h6>
                    <div class="mb-2">
                        <label class="form-label small mb-1">Nominal Diterima (Rp)</label>
                        <input type="number" name="initial_payment_amount" id="initialPaymentInput" class="form-control" min="0" value="{{ old('initial_payment_amount', 0) }}">
                    </div>
                    <div class="mb-2">
                        <label class="form-label small mb-1">Metode Bayar</label>
                        <select name="initial_payment_method" class="form-select">
                            <option value="cash">Cash / Tunai</option>
                            <option value="transfer">Transfer Bank</option>
                            <option value="qris">QRIS</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small mb-1">Catatan Pembayaran</label>
                        <input type="text" name="initial_payment_notes" class="form-control form-control-sm" placeholder="Contoh: DP 50% BCA">
                    </div>

                    <div class="d-flex justify-content-between fw-semibold text-danger bg-light p-2 rounded mb-3">
                        <span>Sisa Tagihan</span>
                        <span id="summaryRemaining">Rp 0</span>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 fw-bold py-2">Simpan Pesanan</button>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
    (function () {
        const catalog = @json($produks->map(fn($p) => [
            'id' => $p->id,
            'nama_produk' => $p->nama_produk,
            'sku' => $p->sku,
            'type' => $p->type,
            'harga' => $p->harga,
            'stock' => $p->stock,
            'kategori' => $p->kategori?->nama_kategori ?? '',
        ])->values());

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
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'list-group-item list-group-item-action d-flex justify-content-between align-items-center';
                    const badge = item.type === 'service'
                        ? '<span class="badge bg-info text-dark">Jasa</span>'
                        : `<span class="badge bg-secondary">Stok: ${item.stock}</span>`;
                    btn.innerHTML = `<div><div class="fw-semibold">${item.nama_produk}</div><small class="text-muted">${item.sku || item.kategori}</small></div><div class="text-end">${badge}<div class="small fw-semibold">${formatRp(item.harga)}</div></div>`;
                    btn.addEventListener('click', () => {
                        addRow(item);
                        searchInput.value = '';
                        resultsBox.style.display = 'none';
                    });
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
            tr.innerHTML = `
                <td>
                    <input type="hidden" name="items[${idx}][produk_id]" value="${item.id}">
                    <div class="fw-semibold">${item.nama_produk}</div>
                    <div class="small text-muted mb-1">${isProduct ? 'Barang Fisik (Stok: ' + item.stock + ')' : 'Jasa (Harga dapat disesuaikan)'}</div>
                    <input type="text" name="items[${idx}][notes]" class="form-control form-control-sm" placeholder="Catatan/spesifikasi item (opsional)">
                </td>
                <td>
                    <input type="number" name="items[${idx}][unit_price]" class="form-control form-control-sm row-price" min="0" value="${item.harga}" ${isProduct ? 'readonly' : ''} required>
                </td>
                <td>
                    <input type="number" name="items[${idx}][quantity]" class="form-control form-control-sm row-qty" min="1" ${isProduct ? 'max="' + item.stock + '"' : ''} value="1" required>
                </td>
                <td class="fw-semibold row-subtotal">${formatRp(item.harga)}</td>
                <td>
                    <button type="button" class="btn btn-sm btn-outline-danger remove-row"><i class="bi bi-trash"></i></button>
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
@endsection
