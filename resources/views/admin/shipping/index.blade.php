@extends('layouts.app')

@section('title', 'Ongkos Kirim')

@section('content')
    <x-admin.page-header title="Pengaturan Ongkos Kirim" subtitle="Atur tarif flat pengiriman, gratis ongkir minimal belanja, dan zona kurir opsional untuk layanan Diantar" />

    @if($errors->any())
        <div class="alert alert-danger py-2 small mb-3">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <x-admin.card>
        <form method="POST" action="{{ route('admin.shipping.save') }}" class="d-flex flex-column gap-4">
            @csrf

            <div class="row g-3">
                <div class="col-12 col-md-6">
                    <label for="shipping_flat_rate" class="form-label small fw-medium mb-1">Ongkir Flat Standar (Rp) *</label>
                    <input type="number"
                           id="shipping_flat_rate"
                           name="shipping_flat_rate"
                           min="0"
                           max="10000000"
                           required
                           class="admin-input tabular-nums w-100 @error('shipping_flat_rate') is-invalid @enderror"
                           value="{{ old('shipping_flat_rate', $kontak->shipping_flat_rate ?? 0) }}"
                           placeholder="0">
                    <div class="form-text small" style="color: var(--admin-muted);">
                        Berlaku otomatis saat pelanggan memilih layanan Diantar jika daftar zona di bawah dikosongkan. Isi 0 untuk gratis ongkir.
                    </div>
                    @error('shipping_flat_rate')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-12 col-md-6">
                    <label for="free_shipping_min_subtotal" class="form-label small fw-medium mb-1">Minimal Belanja Gratis Ongkir (Rp, Opsional)</label>
                    <input type="number"
                           id="free_shipping_min_subtotal"
                           name="free_shipping_min_subtotal"
                           min="0"
                           max="1000000000"
                           class="admin-input tabular-nums w-100 @error('free_shipping_min_subtotal') is-invalid @enderror"
                           value="{{ old('free_shipping_min_subtotal', $kontak->free_shipping_min_subtotal ?? '') }}"
                           placeholder="Kosongkan jika tidak ada promo gratis ongkir">
                    <div class="form-text small" style="color: var(--admin-muted);">
                        Jika subtotal belanja mencapai nominal ini, ongkos kirim otomatis menjadi Rp 0.
                    </div>
                    @error('free_shipping_min_subtotal')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>

            <hr class="my-1" style="border-color: var(--admin-divider);">

            <div>
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                    <div>
                        <h2 class="h6 fw-semibold mb-0" style="color: var(--admin-text);">
                            <i class="bi bi-truck me-1" style="color: var(--admin-gold-text);"></i>Daftar Zona atau Area Pengiriman (Opsional)
                        </h2>
                        <p class="small mb-0" style="color: var(--admin-muted);">
                            Kosongkan semua baris jika hanya memakai tarif flat standar. Jika diisi, pelanggan akan memilih area tujuan saat checkout layanan Diantar.
                        </p>
                    </div>
                    <button type="button" id="addShippingZoneBtn" class="btn-admin-secondary btn-admin-sm">
                        <i class="bi bi-plus-lg"></i>
                        <span>Tambah Zona</span>
                    </button>
                </div>

                @php
                    $zoneSeed = old('shipping_zones');
                    if (!is_array($zoneSeed)) {
                        $zoneSeed = $kontak ? $kontak->shippingZonesList() : [];
                    }
                    if (empty($zoneSeed)) {
                        $zoneSeed = [['name' => '', 'cost' => '']];
                    }
                @endphp

                <div id="shippingZonesContainer" class="d-flex flex-column gap-3">
                    @foreach($zoneSeed as $idx => $zoneRow)
                        <div class="row g-3 align-items-end mx-0 p-3 rounded-3 border js-zone-row" style="background-color: var(--admin-bg); border-color: var(--admin-border) !important;">
                            <div class="col-12 col-md-6 mt-0">
                                <label class="form-label small fw-medium mb-1">Nama Area / Kurir</label>
                                <input type="text"
                                       name="shipping_zones[{{ $idx }}][name]"
                                       maxlength="100"
                                       class="admin-input w-100 js-zone-name"
                                       value="{{ $zoneRow['name'] ?? '' }}"
                                       placeholder="Contoh Dalam Kota Semarang">
                            </div>
                            <div class="col-8 col-md-4 mt-2 mt-md-0">
                                <label class="form-label small fw-medium mb-1">Tarif Ongkir (Rp)</label>
                                <input type="number"
                                       name="shipping_zones[{{ $idx }}][cost]"
                                       min="0"
                                       max="10000000"
                                       class="admin-input tabular-nums w-100 js-zone-cost"
                                       value="{{ $zoneRow['cost'] ?? '' }}"
                                       placeholder="15000">
                            </div>
                            <div class="col-4 col-md-2 mt-2 mt-md-0 text-end">
                                <button type="button" class="btn-admin-danger btn-admin-sm w-100 justify-content-center js-remove-zone" style="height: 38px;">
                                    <i class="bi bi-trash"></i>
                                    <span class="d-none d-lg-inline">Hapus</span>
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div>
                <button type="submit" class="btn-admin-primary w-100 w-sm-auto">
                    <i class="bi bi-check2"></i>
                    <span>Simpan Pengaturan Ongkir</span>
                </button>
            </div>
        </form>
    </x-admin.card>
@endsection

@push('scripts')
<script>
    (function () {
        const container = document.getElementById('shippingZonesContainer');
        const addBtn = document.getElementById('addShippingZoneBtn');
        if (!container || !addBtn) return;

        function reindexZones() {
            const rows = container.querySelectorAll('.js-zone-row');
            rows.forEach((row, idx) => {
                const nameInput = row.querySelector('.js-zone-name');
                const costInput = row.querySelector('.js-zone-cost');
                if (nameInput) nameInput.name = `shipping_zones[${idx}][name]`;
                if (costInput) costInput.name = `shipping_zones[${idx}][cost]`;
            });
        }

        function bindRemove(btn) {
            if (!btn) return;
            btn.addEventListener('click', function () {
                const row = btn.closest('.js-zone-row');
                if (!row) return;
                if (container.querySelectorAll('.js-zone-row').length > 1) {
                    row.remove();
                    reindexZones();
                } else {
                    row.querySelectorAll('input').forEach((inp) => { inp.value = ''; });
                }
            });
        }

        container.querySelectorAll('.js-remove-zone').forEach(bindRemove);

        addBtn.addEventListener('click', function () {
            const firstRow = container.querySelector('.js-zone-row');
            if (!firstRow) return;
            const clone = firstRow.cloneNode(true);
            clone.querySelectorAll('input').forEach((inp) => { inp.value = ''; });
            container.appendChild(clone);
            bindRemove(clone.querySelector('.js-remove-zone'));
            reindexZones();
        });
    })();
</script>
@endpush
