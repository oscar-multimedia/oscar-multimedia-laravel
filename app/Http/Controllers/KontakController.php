<?php

namespace App\Http\Controllers;

use App\Models\Kontak;
use Illuminate\Http\Request;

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
        $request->merge([
            'alamat' => is_string($request->alamat) ? trim($request->alamat) : $request->alamat,
            'email' => is_string($request->email) ? trim($request->email) : $request->email,
        ]);

        $request->validate([
            'alamat' => 'required|string|max:1000',
            'email' => 'required|email|max:255',
            'maps_link' => 'nullable|url|max:500',
            'whatsapp_link' => 'nullable|url|max:500',
        ], [
            'alamat.required' => 'Alamat toko wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'maps_link.url' => 'Link Google Maps harus berupa URL valid (diawali https://).',
            'whatsapp_link.url' => 'Link WhatsApp harus berupa URL valid (diawali https://).',
        ]);

        Kontak::updateOrCreate(
            ['id' => 1], // paksa hanya 1 record yang boleh ada
            [
                'alamat' => $request->alamat,
                'email' => $request->email,
                'maps_link' => $request->maps_link,
                'whatsapp_link' => $request->whatsapp_link,
            ]
        );

        \Illuminate\Support\Facades\Cache::forget('site_kontak');

        return redirect()->route('admin.kontak.index')->with('success', 'Data kontak berhasil disimpan!');
    }
}
