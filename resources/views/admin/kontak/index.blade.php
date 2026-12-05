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
                <textarea name="alamat" class="admin-input w-100" rows="3" required>{{ old('alamat', $kontak->alamat ?? '') }}</textarea>
            </div>

            <div>
                <label class="form-label small fw-medium mb-1">Email *</label>
                <input type="email" name="email" class="admin-input w-100" value="{{ old('email', $kontak->email ?? '') }}" required>
            </div>

            <div>
                <label class="form-label small fw-medium mb-1">Link Google Maps</label>
                <input type="url" name="maps_link" class="admin-input w-100" value="{{ old('maps_link', $kontak->maps_link ?? '') }}">
            </div>

            <div>
                <label class="form-label small fw-medium mb-1">Link WhatsApp</label>
                <input type="url" name="whatsapp_link" class="admin-input w-100" value="{{ old('whatsapp_link', $kontak->whatsapp_link ?? '') }}">
            </div>

            <div>
                <button type="submit" class="btn-admin-primary">
                    <i class="bi bi-check2"></i>
                    <span>Simpan Perubahan</span>
                </button>
            </div>
        </form>
    </x-admin.card>
@endsection
