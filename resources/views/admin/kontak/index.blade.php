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
                <h2 class="h6 fw-semibold mb-1" style="color: var(--admin-text);">
                    <i class="bi bi-bank me-1" style="color: var(--admin-gold-text);"></i>Pengaturan Rekening &amp; QRIS Pembayaran
                </h2>
                <p class="small mb-3" style="color: var(--admin-muted);">Ditampilkan di halaman Checkout agar pelanggan dapat melakukan transfer atau scan QRIS.</p>

                <div class="row g-3">
                    <div class="col-12 col-md-4">
                        <label for="bank_name" class="form-label small fw-medium mb-1">Nama Bank</label>
                        <input type="text" id="bank_name" name="bank_name" maxlength="100"
                               class="admin-input w-100 @error('bank_name') is-invalid @enderror"
                               value="{{ old('bank_name', $kontak->bank_name ?? '') }}"
                               placeholder="Contoh: BCA / Mandiri / BRI">
                        @error('bank_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 col-md-4">
                        <label for="bank_account_number" class="form-label small fw-medium mb-1">Nomor Rekening</label>
                        <input type="text" id="bank_account_number" name="bank_account_number" maxlength="50"
                               class="admin-input font-monospace w-100 @error('bank_account_number') is-invalid @enderror"
                               value="{{ old('bank_account_number', $kontak->bank_account_number ?? '') }}"
                               placeholder="Contoh: 1234567890">
                        @error('bank_account_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 col-md-4">
                        <label for="bank_account_holder" class="form-label small fw-medium mb-1">Atas Nama</label>
                        <input type="text" id="bank_account_holder" name="bank_account_holder" maxlength="100"
                               class="admin-input w-100 @error('bank_account_holder') is-invalid @enderror"
                               value="{{ old('bank_account_holder', $kontak->bank_account_holder ?? '') }}"
                               placeholder="Contoh: Oscar Multimedia">
                        @error('bank_account_holder')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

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
