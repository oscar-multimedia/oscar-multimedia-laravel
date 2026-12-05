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
        <form method="POST" action="{{ route('admin.kontak.save') }}" class="d-flex flex-column gap-3">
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

            <div>
                <button type="submit" class="btn-admin-primary w-100 w-sm-auto">
                    <i class="bi bi-check2"></i>
                    <span>Simpan Perubahan</span>
                </button>
            </div>
        </form>
    </x-admin.card>
@endsection
