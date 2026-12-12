@extends('layouts.guest')

@section('title', 'Checkout Pesanan - Oscar Multimedia')

@section('content')
@php
    $user = auth()->user();
    $dpAmount = (int) ceil($subtotal / 2);
    $initialPayOption = old('payment_option', 'full');
    $initialClaimed = old('claimed_amount', $initialPayOption === 'dp50' ? $dpAmount : $subtotal);
    $hasBankInfo = !empty($kontak?->bank_name) && !empty($kontak?->bank_account_number);
    $hasQris = !empty($kontak?->qris_image_path);
@endphp

<div class="container py-4">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1" style="color: #1e1b16;">
                <i class="bi bi-credit-card me-2" style="color: #d9a426;"></i>Checkout Pesanan
            </h1>
            <p class="text-muted small mb-0">Lengkapi data pemesan dan unggah bukti pembayaran (atau bayar nanti dari Pesanan Saya).</p>
        </div>
        <a href="{{ route('customer.cart.index') }}" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
            <i class="bi bi-arrow-left me-1"></i>Kembali ke Keranjang
        </a>
    </div>

    @if($errors->any())
        <div class="alert alert-danger rounded-3 mb-4">
            <div class="fw-semibold mb-1"><i class="bi bi-exclamation-circle-fill me-1"></i>Mohon periksa data checkout Anda:</div>
            <ul class="mb-0 small">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('customer.checkout.store') }}" enctype="multipart/form-data">
        @csrf
        <div class="row g-4">
            {{-- Kolom Kiri: Data Pemesan & Pembayaran --}}
            <div class="col-12 col-lg-7 d-flex flex-column gap-4">
                {{-- Card 1: Data Pemesan & Layanan --}}
                <div class="card border rounded-4 shadow-sm">
                    <div class="card-body p-4">
                        <h2 class="h6 fw-bold mb-3 pb-2 border-bottom">1. Data Pemesan &amp; Layanan</h2>

                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <label for="customer_name" class="form-label small fw-semibold">Nama Lengkap / Instansi *</label>
                                <input type="text" id="customer_name" name="customer_name"
                                       class="form-control @error('customer_name') is-invalid @enderror"
                                       value="{{ old('customer_name', $user?->name) }}" required minlength="2" maxlength="100">
                                @error('customer_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-12 col-md-6">
                                <label for="customer_phone" class="form-label small fw-semibold">No. WhatsApp / HP *</label>
                                <input type="tel" id="customer_phone" name="customer_phone"
                                       class="form-control @error('customer_phone') is-invalid @enderror"
                                       value="{{ old('customer_phone', $user?->phone) }}"
                                       required inputmode="numeric" data-digits-only maxlength="15"
                                       placeholder="081234567890">
                                @error('customer_phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-12">
                                <label class="form-label small fw-semibold">Email Nota (Otomatis dari Akun)</label>
                                <input type="email" class="form-control bg-light" value="{{ $user?->email }}" readonly>
                                <div class="form-text small">Salinan nota pesanan akan dikirim ke email ini sebagai cadangan kontak selain WhatsApp.</div>
                            </div>

                            <div class="col-12">
                                <label class="form-label small fw-semibold">Layanan Pengambilan *</label>
                                <div class="row g-2">
                                    <div class="col-6">
                                        <label class="border rounded-3 p-3 w-100 d-flex align-items-center gap-2 bg-light-subtle" style="cursor: pointer;">
                                            <input type="radio" name="delivery_method" value="pickup" class="form-check-input mt-0"
                                                   @checked(old('delivery_method', 'pickup') === 'pickup')>
                                            <span>
                                                <strong class="d-block small">Ambil di Toko</strong>
                                                <span class="text-muted" style="font-size: 0.74rem;">Ambil langsung di Oscar Multimedia</span>
                                            </span>
                                        </label>
                                    </div>
                                    <div class="col-6">
                                        <label class="border rounded-3 p-3 w-100 d-flex align-items-center gap-2 bg-light-subtle" style="cursor: pointer;">
                                            <input type="radio" name="delivery_method" value="delivery" class="form-check-input mt-0"
                                                   @checked(old('delivery_method') === 'delivery')>
                                            <span>
                                                <strong class="d-block small">Diantar</strong>
                                                <span class="text-muted" style="font-size: 0.74rem;">Kirim ke alamat Anda</span>
                                            </span>
                                        </label>
                                    </div>
                                </div>
                                @error('delivery_method')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-12 {{ old('delivery_method', 'pickup') === 'delivery' ? '' : 'd-none' }}" id="shippingAddressWrap">
                                <label for="shipping_address" class="form-label small fw-semibold">Alamat Pengiriman *</label>
                                <textarea id="shipping_address" name="shipping_address" rows="3" maxlength="1000"
                                          class="form-control @error('shipping_address') is-invalid @enderror"
                                          placeholder="Tulis alamat lengkap beserta patokan...">{{ old('shipping_address') }}</textarea>
                                @error('shipping_address')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-12">
                                <label for="orderNotes" class="form-label small fw-semibold">Catatan Tambahan Pesanan</label>
                                <textarea id="orderNotes" name="notes" rows="2" maxlength="1000"
                                          class="form-control @error('notes') is-invalid @enderror"
                                          placeholder="Catatan umum untuk tim produksi (opsional)...">{{ old('notes') }}</textarea>
                                @error('notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Card 2: Skema Pembayaran, Rekening/QRIS & Upload Bukti --}}
                <div class="card border rounded-4 shadow-sm">
                    <div class="card-body p-4">
                        <h2 class="h6 fw-bold mb-3 pb-2 border-bottom">2. Pembayaran &amp; Unggah Bukti</h2>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Pilih Skema Pembayaran *</label>
                            <div class="row g-2">
                                <div class="col-6">
                                    <label class="border rounded-3 p-3 w-100 d-flex align-items-start gap-2" style="cursor: pointer;">
                                        <input type="radio" name="payment_option" value="full" class="form-check-input mt-1"
                                               data-amount="{{ $subtotal }}"
                                               @checked($initialPayOption === 'full')>
                                        <span>
                                            <strong class="d-block small">Lunas (100%)</strong>
                                            <span class="text-danger fw-bold small">Rp {{ number_format($subtotal, 0, ',', '.') }}</span>
                                        </span>
                                    </label>
                                </div>
                                <div class="col-6">
                                    <label class="border rounded-3 p-3 w-100 d-flex align-items-start gap-2" style="cursor: pointer;">
                                        <input type="radio" name="payment_option" value="dp50" class="form-check-input mt-1"
                                               data-amount="{{ $dpAmount }}"
                                               @checked($initialPayOption === 'dp50')>
                                        <span>
                                            <strong class="d-block small">DP Minimal 50%</strong>
                                            <span class="text-dark fw-bold small">Rp {{ number_format($dpAmount, 0, ',', '.') }}</span>
                                        </span>
                                    </label>
                                </div>
                            </div>
                        </div>

                        {{-- Info Rekening & QRIS Toko --}}
                        <div class="rounded-3 p-3 mb-3 border" style="background-color: #faf7f2;">
                            <div class="small fw-bold mb-2"><i class="bi bi-bank me-1 text-warning"></i>Tujuan Pembayaran Resmi Oscar Multimedia</div>
                            <div class="row g-3 align-items-center">
                                <div class="col-12 col-md-7">
                                    @if($hasBankInfo)
                                        <div class="bg-white border rounded-3 p-3">
                                            <div class="small text-muted">Transfer Bank</div>
                                            <div class="fw-bold">{{ $kontak->bank_name }}</div>
                                            <div class="d-flex align-items-center justify-content-between gap-2 my-1">
                                                <span class="fs-5 fw-bold font-monospace" id="bankAccNumber">{{ $kontak->bank_account_number }}</span>
                                                <button type="button" id="copyBankBtn" class="btn btn-sm btn-outline-secondary">
                                                    <i class="bi bi-clipboard me-1"></i>Salin
                                                </button>
                                            </div>
                                            @if($kontak->bank_account_holder)
                                                <div class="small text-muted">a.n. <strong>{{ $kontak->bank_account_holder }}</strong></div>
                                            @endif
                                        </div>
                                    @else
                                        <div class="small text-muted bg-white border rounded-3 p-3">
                                            Informasi rekening bank belum diatur admin. Anda dapat memilih "Upload bukti nanti" atau konfirmasi via WhatsApp setelah membuat pesanan.
                                        </div>
                                    @endif
                                </div>

                                <div class="col-12 col-md-5 text-center">
                                    @if($hasQris)
                                        <div class="bg-white border rounded-3 p-2">
                                            <img src="{{ cloudinary_url($kontak->qris_image_path, 'f_webp,q_auto:eco,w_260,c_limit') }}"
                                                 alt="QRIS Oscar Multimedia"
                                                 class="img-fluid rounded-2 mb-2"
                                                 style="max-height: 150px;">
                                            <div>
                                                <a href="{{ cloudinary_url($kontak->qris_image_path) }}" target="_blank" rel="noopener noreferrer"
                                                   class="btn btn-sm btn-outline-dark w-100">
                                                    <i class="bi bi-download me-1"></i>Buka / Download QRIS
                                                </a>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" value="1" id="uploadLaterCheck" name="upload_later" @checked(old('upload_later'))>
                            <label class="form-check-label small fw-semibold" for="uploadLaterCheck">
                                Upload bukti pembayaran nanti dari halaman Pesanan Saya
                            </label>
                        </div>

                        <div id="proofUploadFields" class="{{ old('upload_later') ? 'd-none' : '' }}">
                            <div class="row g-3">
                                <div class="col-12 col-sm-6">
                                    <label for="payment_method" class="form-label small fw-semibold">Metode Transfer</label>
                                    <select id="payment_method" name="payment_method" class="form-select @error('payment_method') is-invalid @enderror">
                                        <option value="transfer" @selected(old('payment_method', 'transfer') === 'transfer')>Transfer Bank</option>
                                        <option value="qris" @selected(old('payment_method') === 'qris')>QRIS</option>
                                    </select>
                                    @error('payment_method')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                <div class="col-12 col-sm-6">
                                    <label for="claimed_amount" class="form-label small fw-semibold">Nominal yang Ditransfer (Rp)</label>
                                    <input type="number" id="claimed_amount" name="claimed_amount"
                                           min="1" max="{{ $subtotal }}"
                                           value="{{ $initialClaimed }}"
                                           class="form-control @error('claimed_amount') is-invalid @enderror">
                                    @error('claimed_amount')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                <div class="col-12">
                                    <label for="proof_image" class="form-label small fw-semibold">Foto Bukti Pembayaran (JPG/PNG/WEBP, maks. 2 MB)</label>
                                    <input type="file" id="proof_image" name="proof_image"
                                           accept=".jpg,.jpeg,.png,.webp"
                                           class="form-control @error('proof_image') is-invalid @enderror">
                                    @error('proof_image')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                <div class="col-12">
                                    <label for="payment_notes" class="form-label small fw-semibold">Catatan Transfer (Opsional)</label>
                                    <input type="text" id="payment_notes" name="payment_notes" maxlength="255"
                                           value="{{ old('payment_notes') }}"
                                           class="form-control @error('payment_notes') is-invalid @enderror"
                                           placeholder="Contoh: Transfer dari BCA a.n. Budi">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Kolom Kanan: Ringkasan Pesanan --}}
            <div class="col-12 col-lg-5">
                <div class="card border rounded-4 shadow-sm position-sticky" style="top: 84px;">
                    <div class="card-body p-4">
                        <h2 class="h6 fw-bold mb-3 pb-2 border-bottom">Ringkasan Item ({{ count($cartItems) }})</h2>

                        <div class="d-flex flex-column gap-2 mb-3">
                            @foreach($cartItems as $item)
                                <div class="d-flex justify-content-between align-items-start gap-2 small border-bottom pb-2">
                                    <div>
                                        <div class="fw-semibold">{{ $item['product_name'] }}</div>
                                        <div class="text-muted">{{ $item['quantity'] }} x Rp {{ number_format($item['unit_price'], 0, ',', '.') }}</div>
                                        @if(!empty($item['selected_options']))
                                            <div class="text-muted">{{ \App\Models\OrderItem::formatOptionsList($item['selected_options']) }}</div>
                                        @endif
                                        @if($item['notes'])
                                            <div class="text-muted fst-italic">{{ $item['notes'] }}</div>
                                        @endif
                                    </div>
                                    <div class="fw-semibold text-nowrap">Rp {{ number_format($item['subtotal'], 0, ',', '.') }}</div>
                                </div>
                            @endforeach
                        </div>

                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="fw-bold">Total Tagihan</span>
                            <span class="fs-4 fw-bold text-danger">Rp {{ number_format($subtotal, 0, ',', '.') }}</span>
                        </div>

                        <div class="d-grid">
                            <button type="submit" class="btn fw-bold py-2 rounded-3" style="background-color: #e8b535; color: #1e1b16;">
                                <i class="bi bi-check2-circle me-1"></i>Buat Pesanan Sekarang
                            </button>
                        </div>

                        <p class="small text-muted mt-3 mb-0">
                            Pesanan akan segera diproses setelah bukti pembayaran diverifikasi oleh admin Oscar Multimedia.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const deliveryRadios = document.querySelectorAll('input[name="delivery_method"]');
        const shippingWrap = document.getElementById('shippingAddressWrap');
        deliveryRadios.forEach((radio) => {
            radio.addEventListener('change', function () {
                if (shippingWrap) {
                    shippingWrap.classList.toggle('d-none', radio.value !== 'delivery');
                }
            });
        });

        const payOptionRadios = document.querySelectorAll('input[name="payment_option"]');
        const claimedInput = document.getElementById('claimed_amount');
        payOptionRadios.forEach((radio) => {
            radio.addEventListener('change', function () {
                if (claimedInput && radio.checked && radio.dataset.amount) {
                    claimedInput.value = radio.dataset.amount;
                }
            });
        });

        const uploadLaterCheck = document.getElementById('uploadLaterCheck');
        const proofUploadFields = document.getElementById('proofUploadFields');
        if (uploadLaterCheck && proofUploadFields) {
            const syncUploadFields = function () {
                const hidden = uploadLaterCheck.checked;
                proofUploadFields.classList.toggle('d-none', hidden);
                proofUploadFields.querySelectorAll('input, select').forEach((el) => {
                    el.disabled = hidden;
                });
            };
            syncUploadFields();
            uploadLaterCheck.addEventListener('change', syncUploadFields);
        }

        const copyBankBtn = document.getElementById('copyBankBtn');
        const bankAccNumber = document.getElementById('bankAccNumber');
        if (copyBankBtn && bankAccNumber) {
            copyBankBtn.addEventListener('click', async function () {
                const text = bankAccNumber.textContent.trim();
                if (!text) return;
                try {
                    await navigator.clipboard.writeText(text);
                    copyBankBtn.innerHTML = '<i class="bi bi-check2 me-1"></i>Tersalin';
                    setTimeout(() => {
                        copyBankBtn.innerHTML = '<i class="bi bi-clipboard me-1"></i>Salin';
                    }, 1800);
                } catch (_) {}
            });
        }
    })();
</script>
@endpush
