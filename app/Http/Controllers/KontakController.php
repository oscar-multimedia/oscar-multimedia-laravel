<?php

namespace App\Http\Controllers;

use App\Models\Kontak;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class KontakController extends Controller
{
    // Menampilkan form edit kontak di dashboard admin
    public function form()
    {
        $kontak = Kontak::first(); // hanya satu record
        return view('admin.kontak.index', compact('kontak'));
    }

    // public view
    public function show()
    {
        $kontak = \Illuminate\Support\Facades\Cache::remember('site_kontak', 3600, function () {
            return Kontak::first();
        });
        return view('kontak', compact('kontak'));
    }

    // Menyimpan atau update data kontak
    public function storeOrUpdate(Request $request)
    {
        $cleanBankName = is_string($request->bank_name) ? trim($request->bank_name) : $request->bank_name;
        $cleanBankNo = is_string($request->bank_account_number) ? trim($request->bank_account_number) : $request->bank_account_number;
        $cleanBankHolder = is_string($request->bank_account_holder) ? trim($request->bank_account_holder) : $request->bank_account_holder;

        $request->merge([
            'alamat' => is_string($request->alamat) ? trim($request->alamat) : $request->alamat,
            'email' => is_string($request->email) ? trim($request->email) : $request->email,
            'bank_name' => $cleanBankName !== '' ? $cleanBankName : null,
            'bank_account_number' => $cleanBankNo !== '' ? $cleanBankNo : null,
            'bank_account_holder' => $cleanBankHolder !== '' ? $cleanBankHolder : null,
        ]);

        $request->validate([
            'alamat' => 'required|string|max:1000',
            'email' => 'required|email|max:255',
            'maps_link' => 'nullable|url|max:500',
            'whatsapp_link' => 'nullable|url|max:500',
            'bank_name' => 'nullable|string|max:100',
            'bank_account_number' => 'nullable|string|max:50',
            'bank_account_holder' => 'nullable|string|max:100',
            'qris_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ], [
            'alamat.required' => 'Alamat toko wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'maps_link.url' => 'Link Google Maps harus berupa URL valid (diawali https://).',
            'whatsapp_link.url' => 'Link WhatsApp harus berupa URL valid (diawali https://).',
            'qris_image.image' => 'Gambar QRIS harus berupa file gambar.',
            'qris_image.mimes' => 'Format gambar QRIS harus JPG, PNG, atau WEBP.',
            'qris_image.max' => 'Ukuran gambar QRIS maksimal 2 MB.',
        ]);

        $existing = Kontak::find(1) ?? Kontak::first();
        $qrisPath = $existing?->qris_image_path;

        if ($request->boolean('remove_qris') && $qrisPath) {
            try {
                Storage::disk('cloudinary')->delete($qrisPath);
            } catch (\Throwable) {
            }
            $qrisPath = null;
        }

        if ($request->hasFile('qris_image')) {
            if ($qrisPath) {
                try {
                    Storage::disk('cloudinary')->delete($qrisPath);
                } catch (\Throwable) {
                }
            }
            $qrisPath = $request->file('qris_image')->store('payment-qris', 'cloudinary');
        }

        Kontak::updateOrCreate(
            ['id' => 1], // paksa hanya 1 record yang boleh ada
            [
                'alamat' => $request->alamat,
                'email' => $request->email,
                'maps_link' => $request->maps_link,
                'whatsapp_link' => $request->whatsapp_link,
                'bank_name' => $request->bank_name,
                'bank_account_number' => $request->bank_account_number,
                'bank_account_holder' => $request->bank_account_holder,
                'qris_image_path' => $qrisPath,
            ]
        );

        \Illuminate\Support\Facades\Cache::forget('site_kontak');

        return redirect()->route('admin.kontak.index')->with('success', 'Data kontak & info pembayaran berhasil disimpan!');
    }
}
