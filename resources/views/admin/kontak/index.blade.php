@extends('layouts.app')

@section('title', 'Kontak')

@section('content')
    <x-admin.page-header title="Pengaturan Halaman Kontak" subtitle="Kelola alamat toko, Google Maps, email, dan link WhatsApp" />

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
        <form method="POST" action="{{ route('admin.kontak.save') }}" enctype="multipart/form-data" class="d-flex flex-column gap-3">
            @csrf

            <div>
                <label class="form-label small fw-medium mb-1">Alamat *</label>
                <textarea name="alamat" class="admin-input w-100 @error('alamat') is-invalid @enderror" rows="3" required>{{ old('alamat', $kontak->alamat ?? '') }}</textarea>
                @error('alamat')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div>
                <label class="form-label small fw-medium mb-1">Email *</label>
                <input type="email" name="email" class="admin-input w-100 @error('email') is-invalid @enderror" value="{{ old('email', $kontak->email ?? '') }}" required>
                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div>
                <label class="form-label small fw-medium mb-1">Link Google Maps</label>
                <input type="url" name="maps_link" class="admin-input w-100 @error('maps_link') is-invalid @enderror" value="{{ old('maps_link', $kontak->maps_link ?? '') }}" placeholder="https://maps.google.com/...">
                @error('maps_link')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div>
                <label class="form-label small fw-medium mb-1">Link WhatsApp</label>
                <input type="url" name="whatsapp_link" class="admin-input w-100 @error('whatsapp_link') is-invalid @enderror" value="{{ old('whatsapp_link', $kontak->whatsapp_link ?? '') }}" placeholder="https://wa.me/628...">
                @error('whatsapp_link')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <hr class="my-2" style="border-color: var(--admin-divider);">

            <div>
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                    <div>
                        <h2 class="h6 fw-semibold mb-0" style="color: var(--admin-text);">
                            <i class="bi bi-bank me-1" style="color: var(--admin-gold-text);"></i>Pengaturan Rekening &amp; QRIS Pembayaran
                        </h2>
                        <p class="small mb-0" style="color: var(--admin-muted);">Ditampilkan di halaman Checkout &amp; Detail Pesanan agar pelanggan dapat transfer multi-bank atau scan QRIS.</p>
                    </div>
                    <button type="button" id="addBankAccountBtn" class="btn-admin-secondary btn-admin-sm">
                        <i class="bi bi-plus-lg"></i>
                        <span>Tambah Rekening</span>
                    </button>
                </div>

                @php
                    $bankSeed = old('bank_accounts');
                    if (!is_array($bankSeed)) {
                        $bankSeed = $kontak ? $kontak->bankAccountsList() : [];
                    }
                    if (empty($bankSeed)) {
                        $bankSeed = [['bank_name' => '', 'account_number' => '', 'account_holder' => '']];
                    }
                @endphp

                <div id="bankAccountsContainer" class="d-flex flex-column gap-2 mb-3">
                    @foreach($bankSeed as $idx => $bankRow)
                        <div class="row g-2 align-items-end p-2 rounded-3 border js-bank-row" style="background-color: var(--admin-bg); border-color: var(--admin-border) !important;">
                            <div class="col-12 col-md-3">
                                <label class="form-label small fw-medium mb-1">Nama Bank</label>
                                <input type="text" name="bank_accounts[{{ $idx }}][bank_name]" maxlength="100"
                                       class="admin-input w-100 js-bank-name"
                                       value="{{ $bankRow['bank_name'] ?? '' }}"
                                       placeholder="Contoh: BCA / Bank Jateng">
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label small fw-medium mb-1">Nomor Rekening</label>
                                <input type="text" name="bank_accounts[{{ $idx }}][account_number]" maxlength="50"
                                       class="admin-input font-monospace w-100 js-bank-number"
                                       value="{{ $bankRow['account_number'] ?? '' }}"
                                       placeholder="Contoh: 2221402571">
                            </div>
                            <div class="col-9 col-md-4">
                                <label class="form-label small fw-medium mb-1">Atas Nama</label>
                                <input type="text" name="bank_accounts[{{ $idx }}][account_holder]" maxlength="100"
                                       class="admin-input w-100 js-bank-holder"
                                       value="{{ $bankRow['account_holder'] ?? '' }}"
                                       placeholder="Contoh: Erwin Hermawan">
                            </div>
                            <div class="col-3 col-md-1 text-end">
                                <button type="button" class="btn-admin-danger btn-admin-sm js-remove-bank" title="Hapus Rekening">
                                    <i class="bi bi-trash"></i>
                                    <span class="d-none">Hapus</span>
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="row g-3">
                    <div class="col-12">
                        <label for="qris_image" class="form-label small fw-medium mb-1">Gambar QRIS Toko (JPG/PNG/WEBP, maks. 2 MB)</label>
                        <input type="file" id="qris_image" name="qris_image" accept=".jpg,.jpeg,.png,.webp"
                               class="admin-input w-100 @error('qris_image') is-invalid @enderror">
                        @error('qris_image')<div class="invalid-feedback">{{ $message }}</div>@enderror

                        @if(!empty($kontak?->qris_image_path))
                            <div class="mt-2 d-flex flex-wrap align-items-center gap-3 p-2 rounded-3 border" style="background-color: var(--admin-bg);">
                                <img src="{{ cloudinary_url($kontak->qris_image_path, 'f_webp,q_auto:eco,w_180,c_limit') }}"
                                     alt="QRIS Aktif"
                                     class="rounded-2 border bg-white p-1"
                                     style="max-height: 100px;">
                                <div>
                                    <div class="small fw-semibold">QRIS aktif saat ini</div>
                                    <div class="form-check mt-1">
                                        <input class="form-check-input" type="checkbox" value="1" id="remove_qris" name="remove_qris">
                                        <label class="form-check-label small" for="remove_qris">Hapus gambar QRIS</label>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <div>
                <button type="submit" class="btn-admin-primary w-100 w-sm-auto">
                    <i class="bi bi-check2"></i>
                    <span>Simpan Perubahan</span>
                </button>
            </div>
        </form>
    </x-admin.card>
@endsection

@push('scripts')
<script>
    (function () {
        const container = document.getElementById('bankAccountsContainer');
        const addBtn = document.getElementById('addBankAccountBtn');
        if (!container || !addBtn) return;

        function reindexBanks() {
            const rows = container.querySelectorAll('.js-bank-row');
            rows.forEach((row, idx) => {
                row.querySelector('.js-bank-name').name = `bank_accounts[${idx}][bank_name]`;
                row.querySelector('.js-bank-number').name = `bank_accounts[${idx}][account_number]`;
                row.querySelector('.js-bank-holder').name = `bank_accounts[${idx}][account_holder]`;
            });
        }

        function bindRemove(btn) {
            btn.addEventListener('click', function () {
                const row = btn.closest('.js-bank-row');
                if (!row) return;
                if (container.querySelectorAll('.js-bank-row').length > 1) {
                    row.remove();
                    reindexBanks();
                } else {
                    row.querySelectorAll('input').forEach((inp) => { inp.value = ''; });
                }
            });
        }

        container.querySelectorAll('.js-remove-bank').forEach(bindRemove);

        addBtn.addEventListener('click', function () {
            const firstRow = container.querySelector('.js-bank-row');
            if (!firstRow) return;
            const clone = firstRow.cloneNode(true);
            clone.querySelectorAll('input').forEach((inp) => { inp.value = ''; });
            container.appendChild(clone);
            bindRemove(clone.querySelector('.js-remove-bank'));
            reindexBanks();
        });
    })();
</script>
@endpush
