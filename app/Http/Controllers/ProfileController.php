<?php

namespace App\Http\Controllers;

use App\Models\Profile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    public function form()
    {
        $profile = Profile::first(); // hanya satu record
        return view('admin.profile.index', compact('profile'));
    }
    
    public function show()
    {
        $profile = \Illuminate\Support\Facades\Cache::remember('site_profile', 3600, function () {
            return Profile::first();
        });
        return view('profile', compact('profile'));
    }

    public function storeOrUpdate(Request $request)
    {
        $request->merge([
            'judul' => is_string($request->judul) ? trim($request->judul) : $request->judul,
            'konten' => is_string($request->konten) ? trim($request->konten) : $request->konten,
        ]);

        $request->validate([
            'judul' => 'required|string|max:255',
            'konten' => 'required|string',
            'logo' => 'nullable|image|mimes:png,jpg,jpeg,webp,ico|max:2048',
        ], [
            'judul.required' => 'Judul profil perusahaan wajib diisi.',
            'konten.required' => 'Konten deskripsi perusahaan wajib diisi.',
            'logo.image' => 'File logo harus berupa gambar.',
            'logo.mimes' => 'Format logo harus png, jpg, jpeg, webp, atau ico.',
            'logo.max' => 'Ukuran file logo maksimal 2MB.',
        ]);

        $data = [
            'judul' => $request->judul,
            'konten' => $request->konten,
        ];

        $profile = Profile::first();

        if ($request->hasFile('logo')) {
            // Hapus logo lama dari Cloudinary jika ada
            if ($profile && $profile->logo) {
                Storage::disk('cloudinary')->delete($profile->logo);
            }
            
            // Upload logo baru ke Cloudinary
            $logoPath = $request->file('logo')->store('logo', 'cloudinary');
            $data['logo'] = $logoPath;
        }

        Profile::updateOrCreate(['id' => 1], $data);

        \Illuminate\Support\Facades\Cache::forget('site_profile');

        return redirect()->route('admin.profile.index')->with('success', 'Profil berhasil diperbarui!');
    }
}
