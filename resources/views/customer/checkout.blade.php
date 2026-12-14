@extends('layouts.guest')

@section('title', 'Checkout Pesanan - Oscar Multimedia')

@section('content')
@php
    $user = auth()->user();
@endphp

<div class="container py-4">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1" style="color: #1e1b16;">
                <i class="bi bi-credit-card me-2" style="color: #d9a426;"></i>Checkout Pesanan
            </h1>
            <p class="text-muted small mb-0">Lengkapi data pemesan, lakukan pembayaran penuh (Lunas), dan unggah bukti pembayaran Anda.</p>
        </div>
        <a href="{{ route('customer.cart.index') }}" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
            <i class="bi bi-arrow-left me-1"></i>Kembali ke Keranjang
        </a>
    </div>

    @if($errors->any())
        <div class="alert alert-danger rounded-3 mb-4">
            <div class="fw-semibold mb-1"><i class="bi bi-exclamation-circle-fill me-1"></i>Mohon periksa data checkout Anda</div>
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

                            @php
                                $shippingZones = $kontak ? $kontak->shippingZonesList() : [];
                                $shippingFlatRate = (int) ($kontak->shipping_flat_rate ?? 0);
                                $freeShippingMin = (int) ($kontak->free_shipping_min_subtotal ?? 0);
                                $qualifiesFreeShipping = $freeShippingMin > 0 && $subtotal >= $freeShippingMin;
                                $oldDelivery = old('delivery_method', 'pickup');
                                $oldZoneRaw = old('shipping_zone');
                                $initialZoneIdx = ($oldZoneRaw !== null && $oldZoneRaw !== '' && isset($shippingZones[(int) $oldZoneRaw]))
                                    ? (int) $oldZoneRaw
                                    : null;
                                $initialShippingCost = 0;
                                if ($oldDelivery === 'delivery' && !$qualifiesFreeShipping) {
                                    if (!empty($shippingZones)) {
                                        $initialShippingCost = $initialZoneIdx !== null ? (int) $shippingZones[$initialZoneIdx]['cost'] : 0;
                                    } else {
                                        $initialShippingCost = $shippingFlatRate;
                                    }
                                }
                                $initialGrandTotal = $subtotal + $initialShippingCost;
                            @endphp
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Layanan Pengambilan *</label>
                                <div class="row g-2">
                                    <div class="col-6">
                                        <label class="border rounded-3 p-3 w-100 h-100 d-flex align-items-center gap-2 bg-light-subtle" style="cursor: pointer;">
                                            <input type="radio" name="delivery_method" value="pickup" class="form-check-input mt-0"
                                                   @checked($oldDelivery === 'pickup')>
                                            <span>
                                                <strong class="d-block small">Ambil di Toko</strong>
                                                <span class="text-muted" style="font-size: 0.74rem;">Gratis, ambil di Oscar Multimedia</span>
                                            </span>
                                        </label>
                                    </div>
                                    <div class="col-6">
                                        <label class="border rounded-3 p-3 w-100 h-100 d-flex align-items-center gap-2 bg-light-subtle" style="cursor: pointer;">
                                            <input type="radio" name="delivery_method" value="delivery" class="form-check-input mt-0"
                                                   @checked($oldDelivery === 'delivery')>
                                            <span>
                                                <strong class="d-block small">Diantar</strong>
                                                <span class="text-muted" style="font-size: 0.74rem;">
                                                    @if($qualifiesFreeShipping)
                                                        Gratis ongkir memenuhi min. belanja
                                                    @elseif(!empty($shippingZones))
                                                        Pilih area pengiriman
                                                    @elseif($shippingFlatRate > 0)
                                                        Ongkir Rp {{ number_format($shippingFlatRate, 0, ',', '.') }}
                                                    @else
                                                        Gratis kirim ke alamat Anda
                                                    @endif
                                                </span>
                                            </span>
                                        </label>
                                    </div>
                                </div>
                                @error('delivery_method')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-12 {{ $oldDelivery === 'delivery' ? '' : 'd-none' }}" id="shippingAddressWrap">
                                @if(!empty($shippingZones))
                                    <div class="mb-3">
                                        <label for="shipping_zone" class="form-label small fw-semibold">Area / Kurir Pengiriman *</label>
                                        <select id="shipping_zone"
                                                name="shipping_zone"
                                                class="form-select @error('shipping_zone') is-invalid @enderror">
                                            <option value="">Pilih area pengiriman</option>
                                            @foreach($shippingZones as $zIdx => $zone)
                                                <option value="{{ $zIdx }}"
                                                        data-cost="{{ (int) $zone['cost'] }}"
                                                        @selected((string) $oldZoneRaw === (string) $zIdx)>
                                                    {{ $zone['name'] }} (Rp {{ number_format($zone['cost'], 0, ',', '.') }})
                                                </option>
                                            @endforeach
                                        </select>
                                        @error('shipping_zone')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                    </div>
                                @endif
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

                {{-- Card 2: Rekening/QRIS & Upload Bukti (Wajib Lunas) --}}
                <div class="card border rounded-4 shadow-sm">
                    <div class="card-body p-4">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 pb-2 border-bottom">
                            <h2 class="h6 fw-bold mb-0">2. Pembayaran (Lunas 100%) &amp; Unggah Bukti</h2>
                            <span class="badge bg-warning-subtle text-dark border border-warning rounded-pill px-2 py-1" style="font-size: 0.72rem;">
                                Wajib Upload Bukti Bayar
                            </span>
                        </div>

                        {{-- Info Rekening & QRIS Toko --}}
                        <div class="mb-3">
                            @include('customer.partials.payment-card', [
                                'kontak' => $kontak,
                                'targetAmount' => $initialGrandTotal,
                            ])
                        </div>

                        <div id="proofUploadFields">
                            <div class="row g-3">
                                <div class="col-12 col-sm-6">
                                    <label for="payment_method" class="form-label small fw-semibold">Metode Pembayaran *</label>
                                    <select id="payment_method" name="payment_method" class="form-select @error('payment_method') is-invalid @enderror" required>
                                        <option value="transfer" @selected(old('payment_method', 'transfer') === 'transfer')>Transfer Bank</option>
                                        <option value="qris" @selected(old('payment_method') === 'qris')>QRIS</option>
                                    </select>
                                    @error('payment_method')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                <div class="col-12 col-sm-6">
                                    <span class="form-label small fw-semibold d-block">Nominal Pembayaran (Lunas)</span>
                                    <div id="checkoutPaymentAmount" class="bg-light border rounded-3 px-3 d-flex align-items-center fw-bold text-danger" style="height: 38px;">
                                        Rp {{ number_format($initialGrandTotal, 0, ',', '.') }}
                                    </div>
                                </div>

                                <div class="col-12">
                                    <label for="proof_image" class="form-label small fw-semibold">Foto Bukti Pembayaran (JPG/PNG/WEBP, maks. 2 MB) *</label>
                                    <input type="file" id="proof_image" name="proof_image"
                                           accept=".jpg,.jpeg,.png,.webp"
                                           class="form-control @error('proof_image') is-invalid @enderror"
                                           required>
                                    @error('proof_image')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                <div class="col-12">
                                    <label for="payment_notes" class="form-label small fw-semibold">Catatan Transfer (Opsional)</label>
                                    <input type="text" id="payment_notes" name="payment_notes" maxlength="255"
                                           value="{{ old('payment_notes') }}"
                                           class="form-control @error('payment_notes') is-invalid @enderror"
                                           placeholder="Contoh Transfer dari BCA a.n. Budi">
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
                        <h2 class="h6 fw-bold mb-1">Ringkasan Item ({{ count($cartItems) }})</h2>
                        @if(($totalCartCount ?? count($cartItems)) > count($cartItems))
                            <div class="small text-muted mb-3">
                                Menampilkan {{ count($cartItems) }} dari {{ $totalCartCount }} item keranjang. Sisa item lain tetap tersimpan di keranjang.
                            </div>
                        @else
                            <div class="border-bottom mb-3 pb-2"></div>
                        @endif

                        <div class="d-flex flex-column gap-2 mb-3">
                            @foreach($cartItems as $item)
                                <div class="d-flex justify-content-between align-items-start gap-2 small border-bottom pb-2">
                                    <div>
                                        <div class="fw-semibold">{{ $item['product_name'] }}</div>
                                        <div class="text-muted">{{ $item['billable_qty'] ?? $item['quantity'] }} {{ $item['unit_label'] ?? 'item' }} x Rp {{ number_format($item['unit_price'], 0, ',', '.') }}</div>
                                        @if(($item['order_delta'] ?? 0) > 0)
                                            <div class="text-muted">Biaya sekali bayar +Rp {{ number_format($item['order_delta'], 0, ',', '.') }}</div>
                                        @endif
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

                        <div class="d-flex justify-content-between align-items-center small text-muted mb-1">
                            <span>Subtotal Item</span>
                            <span>Rp {{ number_format($subtotal, 0, ',', '.') }}</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center small text-muted mb-2 pb-2 border-bottom" id="checkoutShippingRow">
                            <span>
                                Ongkos Kirim
                                <span id="checkoutFreeShippingBadge" class="badge bg-success-subtle text-success border border-success-subtle ms-1 {{ ($oldDelivery === 'delivery' && $qualifiesFreeShipping) ? '' : 'd-none' }}" style="font-size: 0.68rem;">Gratis Ongkir</span>
                            </span>
                            <span id="checkoutShippingAmount">Rp {{ number_format($initialShippingCost, 0, ',', '.') }}</span>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="fw-bold">Total Tagihan</span>
                            <span id="checkoutGrandTotal" class="fs-4 fw-bold text-danger">Rp {{ number_format($initialGrandTotal, 0, ',', '.') }}</span>
                        </div>

                        @if($hasDesignItems ?? false)
                            <div class="form-check p-3 rounded-3 border bg-light-subtle mb-3">
                                <input class="form-check-input @error('confirm_design') is-invalid @enderror"
                                       type="checkbox"
                                       value="1"
                                       id="confirmDesignCheck"
                                       name="confirm_design"
                                       @checked(old('confirm_design'))
                                       required>
                                <label class="form-check-label small" for="confirmDesignCheck">
                                    Saya sudah memeriksa varian, catatan spesifikasi, dan lampiran file/link desain sudah benar dan siap cetak.
                                </label>
                                @error('confirm_design')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            </div>
                        @endif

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
        const shippingInput = document.getElementById('shipping_address');
        const zoneSelect = document.getElementById('shipping_zone');
        const shippingAmountEl = document.getElementById('checkoutShippingAmount');
        const freeBadgeEl = document.getElementById('checkoutFreeShippingBadge');
        const grandTotalEl = document.getElementById('checkoutGrandTotal');
        const paymentAmountEl = document.getElementById('checkoutPaymentAmount');
        const cardAmountEl = document.getElementById('paymentCardTargetAmount');

        const baseSubtotal = {{ (int) $subtotal }};
        const flatRate = {{ (int) $shippingFlatRate }};
        const hasZones = {{ !empty($shippingZones) ? 'true' : 'false' }};
        const qualifiesFreeShipping = {{ $qualifiesFreeShipping ? 'true' : 'false' }};

        function formatRupiah(num) {
            return 'Rp ' + Number(num || 0).toLocaleString('id-ID');
        }

        function computeShippingCost(isDelivery) {
            if (!isDelivery) return 0;
            if (qualifiesFreeShipping) return 0;
            if (hasZones && zoneSelect) {
                const selectedOpt = zoneSelect.options[zoneSelect.selectedIndex];
                if (!selectedOpt || zoneSelect.value === '') return 0;
                return Math.max(0, Number(selectedOpt.dataset.cost || 0));
            }
            return flatRate;
        }

        function syncDeliveryField() {
            const selected = document.querySelector('input[name="delivery_method"]:checked');
            const isDelivery = Boolean(selected && selected.value === 'delivery');
            if (shippingWrap) {
                shippingWrap.classList.toggle('d-none', !isDelivery);
            }
            if (shippingInput) {
                shippingInput.required = isDelivery;
            }
            if (zoneSelect) {
                zoneSelect.required = isDelivery;
            }

            const shippingCost = computeShippingCost(isDelivery);
            const grandTotal = baseSubtotal + shippingCost;
            const formattedGrand = formatRupiah(grandTotal);

            if (shippingAmountEl) {
                shippingAmountEl.textContent = formatRupiah(shippingCost);
            }
            if (freeBadgeEl) {
                freeBadgeEl.classList.toggle('d-none', !(isDelivery && qualifiesFreeShipping));
            }
            if (grandTotalEl) {
                grandTotalEl.textContent = formattedGrand;
            }
            if (paymentAmountEl) {
                paymentAmountEl.textContent = formattedGrand;
            }
            if (cardAmountEl) {
                cardAmountEl.textContent = formattedGrand;
            }
        }

        deliveryRadios.forEach((radio) => {
            radio.addEventListener('change', syncDeliveryField);
        });
        if (zoneSelect) {
            zoneSelect.addEventListener('change', syncDeliveryField);
        }
        syncDeliveryField();
    })();
</script>
@endpush
