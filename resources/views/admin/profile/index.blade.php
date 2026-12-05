@extends('layouts.app')

@section('title', 'Profile')

@section('content')
    <x-admin.page-header title="Pengaturan Halaman Profile" subtitle="Perbarui judul, deskripsi perusahaan, dan logo utama" />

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
        <form action="{{ route('admin.profile.update') }}" method="POST" enctype="multipart/form-data" class="d-flex flex-column gap-3">
            @csrf
            <div>
                <label class="form-label small fw-medium mb-1">Judul *</label>
                <input type="text" name="judul" class="admin-input w-100" value="{{ old('judul', $profile->judul ?? '') }}" required>
            </div>

            <div>
                <label class="form-label small fw-medium mb-1">Konten *</label>
                <textarea name="konten" class="admin-input w-100" rows="7" required>{{ old('konten', $profile->konten ?? '') }}</textarea>
            </div>

            <div>
                <label class="form-label small fw-medium mb-1">Logo</label>
                <input type="file" name="logo" class="admin-input w-100">
                @if (!empty($profile->logo))
                    <img src="{{ cloudinary_url($profile->logo) }}" alt="Logo" width="150" class="mt-3 rounded border">
                @endif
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
