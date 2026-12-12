@extends('layouts.guest')

@section('title', 'Keranjang Belanja - Oscar Multimedia')

@section('content')
<style>
    .cart-item-card {
        transition: background-color 0.2s ease, border-color 0.2s ease;
    }
    .cart-item-card.is-unselected {
        background-color: #f8fafc !important;
        border-color: #e2e8f0 !important;
    }
    .cart-item-card.is-unselected .cart-item-media,
    .cart-item-card.is-unselected .cart-item-details {
        opacity: 0.75;
    }
    .cart-checkbox {
        width: 1.2rem;
        height: 1.2rem;
        border: 2px solid #94a3b8 !important;
        cursor: pointer;
    }
    .cart-checkbox:checked {
        background-color: #d9a426 !important;
        border-color: #b8860b !important;
    }
    .cart-checkbox:focus {
        box-shadow: 0 0 0 0.2rem rgba(232, 181, 53, 0.3) !important;
    }
    .cart-qty-stepper {
        display: inline-flex;
        align-items: center;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        overflow: hidden;
        background: #ffffff;
    }
    .cart-qty-stepper button {
        width: 30px;
        height: 32px;
        border: none;
        background: #faf7f2;
        color: #1e1b16;
        font-weight: 700;
        cursor: pointer;
    }
    .cart-qty-stepper button:hover {
        background: #f3e4b8;
    }
    .cart-qty-stepper input {
        width: 54px;
        height: 32px;
        border: none;
        border-left: 1px solid #e2e8f0;
        border-right: 1px solid #e2e8f0;
        text-align: center;
        font-size: 0.88rem;
        font-weight: 700;
    }
</style>

<div class="container py-4">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1" style="color: #1e1b16;">
                <i class="bi bi-cart3 me-2" style="color: #d9a426;"></i>Keranjang Belanja
            </h1>
            <p class="text-muted small mb-0">Centang item yang ingin dibayar sekarang, atau edit spesifikasi sebelum checkout.</p>
        </div>
        <a href="{{ route('produk') }}" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
            <i class="bi bi-arrow-left me-1"></i>Lanjut Belanja
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show rounded-3 mb-3" role="alert" data-auto-dismiss="3500">
            <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger rounded-3 mb-3">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger rounded-3 mb-3">{{ $errors->first() }}</div>
    @endif

    @if(empty($cartItems))
        <div class="card border rounded-4 shadow-sm text-center py-5 px-3">
            <div class="card-body">
                <i class="bi bi-cart-x display-4 text-muted d-block mb-3"></i>
                <h2 class="h5 fw-bold mb-2">Keranjang Belanja Masih Kosong</h2>
                <p class="text-muted small mb-4">Pilih produk atau jasa cetak dari katalog untuk mulai memesan secara online.</p>
                <a href="{{ route('produk') }}" class="btn fw-bold px-4 rounded-pill" style="background-color: #e8b535; color: #1e1b16;">
                    <i class="bi bi-grid me-1"></i>Lihat Katalog Produk
                </a>
            </div>
        </div>
    @else
        <div class="row g-4">
            <div class="col-12 col-lg-8">
                {{-- Toolbar Pilih Semua & Hapus Terpilih --}}
                <div class="card border rounded-4 shadow-sm mb-3">
                    <div class="card-body py-2 px-3 px-md-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div class="form-check d-flex align-items-center gap-2 m-0">
                            <input class="form-check-input cart-checkbox mt-0" type="checkbox" id="selectAllCartCheckbox" checked>
                            <label class="form-check-label small fw-semibold" for="selectAllCartCheckbox">
                                Pilih Semua ({{ count($cartItems) }} item)
                            </label>
                        </div>

                        <form method="POST" action="{{ route('customer.cart.removeSelected') }}" id="removeSelectedForm" class="m-0">
                            @csrf
                            <div id="removeSelectedKeysInputs"></div>
                            <button type="submit" id="removeSelectedBtn" class="btn btn-sm btn-outline-danger rounded-pill px-3">
                                <i class="bi bi-trash me-1"></i>Hapus Terpilih
                            </button>
                        </form>
                    </div>
                </div>

                <div class="d-flex flex-column gap-3">
                    @foreach($cartItems as $item)
                        @php $produk = $item['produk']; @endphp
                        <div class="card border rounded-4 shadow-sm cart-item-card {{ $item['is_available'] ? '' : 'is-unselected' }}"
                             data-cart-card="{{ $item['key'] }}">
                            <div class="card-body p-3 p-md-4">
                                <div class="d-flex align-items-start gap-3">
                                    {{-- Checkbox Item --}}
                                    <div class="pt-1 flex-shrink-0">
                                        <input type="checkbox"
                                               class="form-check-input cart-checkbox js-cart-item-check"
                                               id="selectItem-{{ $item['key'] }}"
                                               value="{{ $item['key'] }}"
                                               data-subtotal="{{ $item['subtotal'] }}"
                                               data-qty="{{ $item['quantity'] }}"
                                               data-produk-id="{{ $item['produk_id'] }}"
                                               data-product-name="{{ $item['product_name'] }}"
                                               data-is-product="{{ $produk && $produk->isProduct() ? '1' : '0' }}"
                                               data-stock="{{ $item['product_stock'] }}"
                                               aria-label="Pilih {{ $item['product_name'] }}"
                                               @checked($item['is_available'])
                                               @disabled(!$item['is_available'])>
                                    </div>

                                    {{-- Thumbnail --}}
                                    <div class="flex-shrink-0 d-none d-sm-block cart-item-media">
                                        @if($produk && $produk->foto)
                                            <img src="{{ cloudinary_url($produk->foto, 'f_webp,q_auto:eco,w_160,h_160,c_fill') }}"
                                                 alt="{{ $item['product_name'] }}"
                                                 class="rounded-3 border"
                                                 style="width: 80px; height: 80px; object-fit: cover;">
                                        @else
                                            <div class="rounded-3 border bg-light d-flex align-items-center justify-content-center" style="width: 80px; height: 80px;">
                                                <i class="bi bi-image text-muted fs-4"></i>
                                            </div>
                                        @endif
                                    </div>

                                    {{-- Detail Item & Aksi --}}
                                    <div class="flex-grow-1 min-w-0">
                                        <div class="cart-item-details">
                                        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                                            <div>
                                                <h2 class="h6 fw-bold mb-1">
                                                    @if($produk)
                                                        <a href="{{ route('detail', $produk) }}" class="text-decoration-none text-dark">{{ $item['product_name'] }}</a>
                                                    @else
                                                        {{ $item['product_name'] }}
                                                    @endif
                                                </h2>
                                                <div class="small text-muted">
                                                    Harga satuan: <strong class="text-dark">Rp {{ number_format($item['unit_price'], 0, ',', '.') }}</strong>
                                                </div>
                                            </div>
                                            <div class="text-sm-end">
                                                <div class="fw-bold text-danger">Rp {{ number_format($item['subtotal'], 0, ',', '.') }}</div>
                                                @if(!$item['is_available'])
                                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle mt-1">Stok / Produk tidak tersedia</span>
                                                @endif
                                            </div>
                                        </div>

                                        {{-- Chip Opsi/Varian --}}
                                        @if(!empty($item['selected_options']))
                                            <div class="d-flex flex-wrap gap-1 mt-2">
                                                @foreach($item['selected_options'] as $opt)
                                                    <span class="badge bg-light text-dark border rounded-pill fw-semibold" style="font-size: 0.74rem;">
                                                        {{ $opt['group'] }}: {{ $opt['label'] }}{{ ($opt['price_delta'] ?? 0) > 0 ? ' (+Rp ' . number_format($opt['price_delta'], 0, ',', '.') . ')' : '' }}
                                                    </span>
                                                @endforeach
                                            </div>
                                        @endif

                                        @if($item['notes'])
                                            <div class="small bg-light rounded-2 px-2 py-1 mt-2 text-muted">
                                                <strong>Catatan:</strong> {{ $item['notes'] }}
                                            </div>
                                        @endif

                                        {{-- Status Lampiran Desain --}}
                                        <div class="d-flex flex-wrap gap-2 mt-2">
                                            @if($item['design_file_path'])
                                                <a href="{{ cloudinary_url($item['design_file_path']) }}" target="_blank" rel="noopener noreferrer"
                                                   class="badge bg-warning-subtle text-dark border border-warning text-decoration-none py-1 px-2">
                                                    <i class="bi bi-file-earmark-check me-1"></i>File Desain Terlampir
                                                </a>
                                            @elseif($item['design_link'])
                                                <a href="{{ $item['design_link'] }}" target="_blank" rel="noopener noreferrer"
                                                   class="badge bg-light text-dark border text-decoration-none py-1 px-2">
                                                    <i class="bi bi-link-45deg me-1"></i>Link Desain
                                                </a>
                                            @elseif($produk && $produk->needs_design)
                                                <span class="badge bg-warning-subtle text-dark border border-warning-subtle py-1 px-2">
                                                    <i class="bi bi-exclamation-circle me-1"></i>Belum ada desain terlampir
                                                </span>
                                            @endif
                                        </div>

                                        @if($item['exceeds_aggregate_stock'])
                                            <div class="alert alert-warning py-1 px-2 small mt-2 mb-0">
                                                <i class="bi bi-exclamation-triangle-fill me-1"></i>
                                                Gabungan beberapa varian produk ini melebihi stok tersedia (tersisa {{ $item['product_stock'] }} pcs). Pilih salah satu atau kurangi jumlah sebelum checkout.
                                            </div>
                                        @endif
                                        </div>

                                        {{-- Action Row: Qty Stepper + Edit + Hapus --}}
                                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3 pt-2 border-top">
                                            <form method="POST" action="{{ route('customer.cart.update', $item['key']) }}" class="d-flex align-items-center gap-2 js-cart-qty-form">
                                                @csrf
                                                @method('PATCH')
                                                <div class="cart-qty-stepper">
                                                    <button type="button" class="js-cart-qty-minus" aria-label="Kurangi jumlah">−</button>
                                                    <input type="number"
                                                           name="quantity"
                                                           min="1"
                                                           max="{{ $produk && $produk->isProduct() ? max(1, (int) $produk->stock) : 10000 }}"
                                                           value="{{ $item['quantity'] }}"
                                                           class="js-cart-qty-input"
                                                           aria-label="Jumlah">
                                                    <button type="button" class="js-cart-qty-plus" aria-label="Tambah jumlah">+</button>
                                                </div>
                                            </form>

                                            <div class="d-flex align-items-center gap-2">
                                                @if($produk)
                                                    <button type="button"
                                                            class="btn btn-sm btn-outline-secondary"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#editCartModal-{{ $item['key'] }}">
                                                        <i class="bi bi-pencil-square me-1"></i>Edit
                                                    </button>
                                                @endif

                                                <form method="POST" action="{{ route('customer.cart.remove', $item['key']) }}" class="m-0">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                                        <i class="bi bi-trash me-1"></i>Hapus
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Ringkasan Checkout Terpilih --}}
            <div class="col-12 col-lg-4">
                <div class="card border rounded-4 shadow-sm position-sticky" style="top: 84px;">
                    <div class="card-body p-4">
                        <h2 class="h6 fw-bold mb-3">Ringkasan Belanja</h2>

                        <div class="d-flex justify-content-between small text-muted mb-2">
                            <span>Item dipilih</span>
                            <span id="selectedCountLabel">{{ count($cartItems) }} item</span>
                        </div>
                        <div class="d-flex justify-content-between small text-muted mb-2">
                            <span>Total Jumlah</span>
                            <span id="selectedQtyLabel">{{ $totalQty }} pcs</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center pt-2 border-top mb-3">
                            <span class="fw-semibold">Subtotal Terpilih</span>
                            <span class="fs-5 fw-bold text-danger" id="selectedSubtotalLabel">Rp {{ number_format($subtotal, 0, ',', '.') }}</span>
                        </div>

                        <div id="cartAggregateStockAlert" class="alert alert-warning small py-2 px-3 mb-3 d-none"></div>

                        <form method="POST" action="{{ route('customer.cart.checkoutSelected') }}" id="checkoutSelectedForm">
                            @csrf
                            <div id="checkoutSelectedKeysInputs"></div>
                            <div class="d-grid gap-2">
                                <button type="submit"
                                        id="checkoutSelectedBtn"
                                        class="btn fw-bold py-2 rounded-3"
                                        style="background-color: #e8b535; color: #1e1b16;">
                                    <i class="bi bi-bag-check-fill me-1"></i>Lanjut ke Checkout ({{ count($cartItems) }} item)
                                </button>
                            </div>
                        </form>

                        <div id="checkoutEmptyHint" class="small text-danger mt-2 d-none">
                            Pilih minimal 1 item untuk melanjutkan ke checkout.
                        </div>

                        @guest
                            <div class="small text-muted mt-3 mb-0 p-2 rounded-3 bg-light border">
                                <i class="bi bi-info-circle me-1 text-warning"></i>
                                Anda akan diminta masuk / mendaftar sebelum menyelesaikan pesanan — item yang Anda pilih tetap tersimpan.
                            </div>
                        @endguest
                    </div>
                </div>
            </div>
        </div>

        {{-- Modal Edit per Item Keranjang --}}
        @foreach($cartItems as $item)
            @php
                $produk = $item['produk'];
                if (!$produk) continue;
                $isOldForThis = old('_edit_key') === $item['key'];
                $maxEditQty = $produk->isProduct() ? max(1, (int) $produk->stock) : 10000;
                $currentDesignMode = $isOldForThis
                    ? old('design_mode', 'keep')
                    : ($item['design_file_path'] ? 'keep' : ($item['design_link'] ? 'link' : 'file'));
            @endphp
            <div class="modal fade js-cart-edit-modal" id="editCartModal-{{ $item['key'] }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable {{ $produk->needs_design ? 'modal-lg' : 'modal-md' }}">
                    <div class="modal-content rounded-4 border-0 shadow-lg">
                        <div class="modal-header border-bottom px-4 py-3" style="background-color: #faf7f2;">
                            <div>
                                <h2 class="modal-title h6 fw-bold mb-0">Edit Item: {{ $produk->nama_produk }}</h2>
                                <div class="small text-muted">
                                    <strong class="text-danger js-edit-unit-price">Rp {{ number_format($item['unit_price'], 0, ',', '.') }}</strong> / item
                                </div>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>

                        <form method="POST" action="{{ route('customer.cart.edit', $item['key']) }}" enctype="multipart/form-data" class="d-flex flex-column overflow-hidden">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="_edit_key" value="{{ $item['key'] }}">

                            <div class="modal-body p-4 overflow-auto">
                                @if($isOldForThis && $errors->any())
                                    <div class="alert alert-danger py-2 small mb-3">
                                        <ul class="mb-0 ps-3">
                                            @foreach($errors->all() as $err)
                                                <li>{{ $err }}</li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endif

                                <div class="row g-3">
                                    @foreach($produk->optionGroups as $group)
                                        <div class="col-12">
                                            <label for="editOpt-{{ $item['key'] }}-{{ $group->id }}" class="form-label small fw-semibold">
                                                {{ $group->name }} @if($group->is_required)<span class="text-danger">*</span>@endif
                                            </label>
                                            <select id="editOpt-{{ $item['key'] }}-{{ $group->id }}"
                                                    name="options[{{ $group->id }}]"
                                                    class="form-select js-edit-option-select"
                                                    @if($group->is_required) required @endif>
                                                @if(!$group->is_required)
                                                    <option value="" data-price-delta="0">— Tanpa Tambahan (Opsional) —</option>
                                                @endif
                                                @foreach($group->values as $val)
                                                    @php
                                                        $selectedValId = $isOldForThis
                                                            ? old('options.' . $group->id)
                                                            : ($item['selected_option_ids'][$group->id] ?? null);
                                                    @endphp
                                                    <option value="{{ $val->id }}"
                                                            data-price-delta="{{ (int) $val->price_delta }}"
                                                            @selected((string) $selectedValId === (string) $val->id)>
                                                        {{ $val->label }}{{ $val->price_delta > 0 ? ' (+Rp ' . number_format($val->price_delta, 0, ',', '.') . ')' : '' }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    @endforeach

                                    <div class="col-12 col-sm-6">
                                        <label for="editQty-{{ $item['key'] }}" class="form-label small fw-semibold">Jumlah *</label>
                                        <input type="number"
                                               id="editQty-{{ $item['key'] }}"
                                               name="quantity"
                                               min="1"
                                               max="{{ $maxEditQty }}"
                                               value="{{ $isOldForThis ? old('quantity', $item['quantity']) : $item['quantity'] }}"
                                               class="form-control js-edit-qty-input"
                                               required>
                                        @if($produk->isProduct())
                                            <div class="form-text small">Maksimal stok tersedia: {{ $produk->stock }} pcs</div>
                                        @endif
                                    </div>

                                    <div class="col-12">
                                        <label for="editNotes-{{ $item['key'] }}" class="form-label small fw-semibold">Catatan Spesifikasi</label>
                                        <textarea id="editNotes-{{ $item['key'] }}"
                                                  name="notes"
                                                  rows="2"
                                                  maxlength="500"
                                                  class="form-control">{{ $isOldForThis ? old('notes', $item['notes']) : $item['notes'] }}</textarea>
                                    </div>

                                    @if($produk->needs_design)
                                        <div class="col-12 border-top pt-3">
                                            <label class="form-label small fw-semibold d-block mb-2">Lampiran Desain</label>
                                            <div class="d-flex flex-wrap gap-2 mb-3">
                                                @if($item['design_file_path'])
                                                    <label class="btn btn-sm btn-outline-secondary">
                                                        <input type="radio" name="design_mode" value="keep" class="form-check-input me-1 js-edit-design-mode" @checked($currentDesignMode === 'keep')>
                                                        Pertahankan File Saat Ini
                                                    </label>
                                                @endif
                                                <label class="btn btn-sm btn-outline-secondary">
                                                    <input type="radio" name="design_mode" value="file" class="form-check-input me-1 js-edit-design-mode" @checked($currentDesignMode === 'file')>
                                                    {{ $item['design_file_path'] ? 'Ganti Upload File' : 'Upload File' }}
                                                </label>
                                                <label class="btn btn-sm btn-outline-secondary">
                                                    <input type="radio" name="design_mode" value="link" class="form-check-input me-1 js-edit-design-mode" @checked($currentDesignMode === 'link')>
                                                    Gunakan Link Desain
                                                </label>
                                                @if($item['design_file_path'] || $item['design_link'])
                                                    <label class="btn btn-sm btn-outline-danger">
                                                        <input type="radio" name="design_mode" value="none" class="form-check-input me-1 js-edit-design-mode" @checked($currentDesignMode === 'none')>
                                                        Hapus Desain
                                                    </label>
                                                @endif
                                            </div>

                                            <div class="js-edit-file-panel {{ $currentDesignMode === 'file' ? '' : 'd-none' }}">
                                                @auth
                                                    <input type="file" name="design_file" accept=".jpg,.jpeg,.png,.webp,.pdf" class="form-control">
                                                    <div class="form-text small">JPG, PNG, WEBP, atau PDF (Maks. 4 MB).</div>
                                                @else
                                                    <div class="alert alert-warning small py-2 mb-0">
                                                        Silakan <a href="{{ route('login') }}" class="fw-semibold">masuk akun</a> untuk mengunggah file langsung, atau pilih <strong>Gunakan Link Desain</strong>.
                                                    </div>
                                                @endauth
                                            </div>

                                            <div class="js-edit-link-panel {{ $currentDesignMode === 'link' ? '' : 'd-none' }}">
                                                <input type="url"
                                                       name="design_link"
                                                       maxlength="500"
                                                       value="{{ $isOldForThis ? old('design_link', $item['design_link']) : $item['design_link'] }}"
                                                       class="form-control"
                                                       placeholder="https://drive.google.com/file/d/...">
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </div>

                            <div class="modal-footer border-top px-4 py-3 d-flex flex-wrap justify-content-between align-items-center gap-2" style="background-color: #faf7f2;">
                                <div>
                                    <span class="small text-muted d-block">Subtotal Item</span>
                                    <strong class="fs-5 text-danger js-edit-subtotal" data-base-price="{{ (int) $produk->harga }}">
                                        Rp {{ number_format($item['subtotal'], 0, ',', '.') }}
                                    </strong>
                                </div>
                                <div class="d-flex gap-2">
                                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                                    <button type="submit" class="btn fw-bold" style="background-color: #e8b535; color: #1e1b16;">
                                        <i class="bi bi-check2 me-1"></i>Simpan Perubahan
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @endforeach
    @endif
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const selectAllCheckbox = document.getElementById('selectAllCartCheckbox');
        const itemChecks = Array.from(document.querySelectorAll('.js-cart-item-check'));
        const selectedCountEl = document.getElementById('selectedCountLabel');
        const selectedQtyEl = document.getElementById('selectedQtyLabel');
        const selectedSubtotalEl = document.getElementById('selectedSubtotalLabel');
        const checkoutBtn = document.getElementById('checkoutSelectedBtn');
        const checkoutInputsWrap = document.getElementById('checkoutSelectedKeysInputs');
        const removeBtn = document.getElementById('removeSelectedBtn');
        const removeInputsWrap = document.getElementById('removeSelectedKeysInputs');
        const emptyHint = document.getElementById('checkoutEmptyHint');
        const aggregateAlert = document.getElementById('cartAggregateStockAlert');

        function syncHiddenKeys(container, keys) {
            if (!container) return;
            container.innerHTML = '';
            keys.forEach((k) => {
                const inp = document.createElement('input');
                inp.type = 'hidden';
                inp.name = 'selected_keys[]';
                inp.value = k;
                container.appendChild(inp);
            });
        }

        function refreshCartSelection() {
            if (itemChecks.length === 0) return;

            const fmt = new Intl.NumberFormat('id-ID');
            const selectedKeys = [];
            let totalQty = 0;
            let totalSubtotal = 0;
            const qtyByProduct = {};
            const metaByProduct = {};

            itemChecks.forEach((chk) => {
                const card = document.querySelector(`[data-cart-card="${chk.value}"]`);
                const checked = chk.checked && !chk.disabled;
                if (card) {
                    card.classList.toggle('is-unselected', !checked);
                }

                if (checked) {
                    selectedKeys.push(chk.value);
                    const q = Number(chk.dataset.qty || 0);
                    totalQty += q;
                    totalSubtotal += Number(chk.dataset.subtotal || 0);

                    if (chk.dataset.isProduct === '1' && chk.dataset.produkId) {
                        const pid = chk.dataset.produkId;
                        qtyByProduct[pid] = (qtyByProduct[pid] || 0) + q;
                        metaByProduct[pid] = {
                            name: chk.dataset.productName || 'Produk',
                            stock: Number(chk.dataset.stock || 0),
                        };
                    }
                }
            });

            const enabledChecks = itemChecks.filter((c) => !c.disabled);
            if (selectAllCheckbox) {
                selectAllCheckbox.checked = enabledChecks.length > 0 && selectedKeys.length === enabledChecks.length;
                selectAllCheckbox.indeterminate = selectedKeys.length > 0 && selectedKeys.length < enabledChecks.length;
            }

            if (selectedCountEl) selectedCountEl.textContent = selectedKeys.length + ' item';
            if (selectedQtyEl) selectedQtyEl.textContent = totalQty + ' pcs';
            if (selectedSubtotalEl) selectedSubtotalEl.textContent = 'Rp ' + fmt.format(totalSubtotal);

            syncHiddenKeys(checkoutInputsWrap, selectedKeys);
            syncHiddenKeys(removeInputsWrap, selectedKeys);

            const overStockErrors = [];
            Object.entries(qtyByProduct).forEach(([pid, sumQty]) => {
                const meta = metaByProduct[pid];
                if (meta && sumQty > meta.stock) {
                    overStockErrors.push(`Total gabungan ${meta.name} (${sumQty} pcs) melebihi stok tersedia (${meta.stock} pcs).`);
                }
            });

            if (aggregateAlert) {
                if (overStockErrors.length > 0) {
                    aggregateAlert.textContent = overStockErrors.join(' ');
                    aggregateAlert.classList.remove('d-none');
                } else {
                    aggregateAlert.classList.add('d-none');
                }
            }

            if (removeBtn) {
                removeBtn.disabled = selectedKeys.length === 0;
            }

            if (checkoutBtn) {
                checkoutBtn.disabled = selectedKeys.length === 0 || overStockErrors.length > 0;
                checkoutBtn.innerHTML = `<i class="bi bi-bag-check-fill me-1"></i>Lanjut ke Checkout (${selectedKeys.length} item)`;
            }

            if (emptyHint) {
                emptyHint.classList.toggle('d-none', selectedKeys.length > 0);
            }
        }

        if (selectAllCheckbox) {
            selectAllCheckbox.addEventListener('change', function () {
                const target = selectAllCheckbox.checked;
                itemChecks.forEach((chk) => {
                    if (!chk.disabled) chk.checked = target;
                });
                refreshCartSelection();
            });
        }

        itemChecks.forEach((chk) => {
            chk.addEventListener('change', refreshCartSelection);
        });

        refreshCartSelection();

        // Stepper qty langsung submit PATCH
        document.querySelectorAll('.js-cart-qty-form').forEach((form) => {
            const input = form.querySelector('.js-cart-qty-input');
            const minus = form.querySelector('.js-cart-qty-minus');
            const plus = form.querySelector('.js-cart-qty-plus');
            if (!input) return;

            if (minus) {
                minus.addEventListener('click', function () {
                    const next = Math.max(1, (parseInt(input.value || '1', 10) || 1) - 1);
                    if (next !== parseInt(input.value, 10)) {
                        input.value = next;
                        form.submit();
                    }
                });
            }
            if (plus) {
                plus.addEventListener('click', function () {
                    const max = parseInt(input.max || '10000', 10) || 10000;
                    const next = Math.min(max, (parseInt(input.value || '1', 10) || 1) + 1);
                    if (next !== parseInt(input.value, 10)) {
                        input.value = next;
                        form.submit();
                    }
                });
            }
            input.addEventListener('change', function () {
                form.submit();
            });
        });

        // Live harga & tab desain di dalam setiap modal Edit Item
        document.querySelectorAll('.js-cart-edit-modal').forEach((modal) => {
            const optionSelects = modal.querySelectorAll('.js-edit-option-select');
            const qtyInput = modal.querySelector('.js-edit-qty-input');
            const unitEl = modal.querySelector('.js-edit-unit-price');
            const subtotalEl = modal.querySelector('.js-edit-subtotal');
            const modeRadios = modal.querySelectorAll('.js-edit-design-mode');
            const filePanel = modal.querySelector('.js-edit-file-panel');
            const linkPanel = modal.querySelector('.js-edit-link-panel');

            function updateModalPrice() {
                if (!subtotalEl || !qtyInput) return;
                const base = Number(subtotalEl.dataset.basePrice || 0);
                let delta = 0;
                optionSelects.forEach((sel) => {
                    const opt = sel.options[sel.selectedIndex];
                    if (opt) delta += Number(opt.dataset.priceDelta || 0);
                });
                let qty = parseInt(qtyInput.value || '1', 10);
                if (Number.isNaN(qty) || qty < 1) qty = 1;
                const unit = base + delta;
                const fmt = new Intl.NumberFormat('id-ID');
                if (unitEl) unitEl.textContent = 'Rp ' + fmt.format(unit);
                subtotalEl.textContent = 'Rp ' + fmt.format(unit * qty);
            }

            optionSelects.forEach((sel) => sel.addEventListener('change', updateModalPrice));
            if (qtyInput) qtyInput.addEventListener('input', updateModalPrice);

            modeRadios.forEach((radio) => {
                radio.addEventListener('change', function () {
                    if (!radio.checked) return;
                    if (filePanel) filePanel.classList.toggle('d-none', radio.value !== 'file');
                    if (linkPanel) linkPanel.classList.toggle('d-none', radio.value !== 'link');
                });
            });
        });

        @if(old('_edit_key') && $errors->any())
            document.addEventListener('DOMContentLoaded', function () {
                const targetModal = document.getElementById('editCartModal-' + @json(old('_edit_key')));
                if (targetModal && typeof bootstrap !== 'undefined') {
                    bootstrap.Modal.getOrCreateInstance(targetModal).show();
                }
            });
        @endif
    })();
</script>
@endpush
