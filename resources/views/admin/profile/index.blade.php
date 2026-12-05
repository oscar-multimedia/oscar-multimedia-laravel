@extends('layouts.app')

@section('title', 'Profile')

@section('content')
    <x-admin.page-header title="Pengaturan Halaman Profile" subtitle="Perbarui judul, deskripsi perusahaan, dan logo utama" />

    <x-admin.card>
        <form action="{{ route('admin.profile.update') }}" method="POST" enctype="multipart/form-data" class="d-flex flex-column gap-3">
            @csrf
            <div>
                <label class="form-label small fw-medium mb-1">Judul</label>
                <input type="text" name="judul" class="admin-input w-100" value="{{ old('judul', $profile->judul ?? '') }}">
            </div>

            <div>
                <label class="form-label small fw-medium mb-1">Konten</label>
                <textarea name="konten" class="admin-input w-100" rows="7">{{ old('konten', $profile->konten ?? '') }}</textarea>
            </div>

            <div>
                <label class="form-label small fw-medium mb-1">Logo</label>
                <input type="file" name="logo" class="admin-input w-100">
                @if (!empty($profile->logo))
                    <img src="{{ cloudinary_url($profile->logo) }}" alt="Logo" width="150" class="mt-3 rounded border">
                @endif
            </div>

            <div>
                <button type="submit" class="btn-admin-primary">Simpan Perubahan</button>
            </div>
        </form>
    </x-admin.card>
@endsection
