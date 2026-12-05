<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use Illuminate\Http\Request;

class KategoriController extends Controller
{
    public function index()
    {
        $kategori = Kategori::orderByDesc('created_at')->orderByDesc('id')->paginate(10)->withQueryString();
        return view('admin.kategori.index', compact('kategori'));
    }

    public function store(Request $request)
    {
        $request->merge([
            'nama_kategori' => is_string($request->nama_kategori) ? trim($request->nama_kategori) : $request->nama_kategori,
        ]);

        $request->validate([
            'nama_kategori' => 'required|string|min:2|max:100|unique:kategoris,nama_kategori',
        ], [
            'nama_kategori.required' => 'Nama kategori wajib diisi.',
            'nama_kategori.min' => 'Nama kategori minimal 2 karakter.',
            'nama_kategori.max' => 'Nama kategori maksimal 100 karakter.',
            'nama_kategori.unique' => 'Nama kategori sudah terdaftar.',
        ]);

        Kategori::create([
            'nama_kategori' => $request->nama_kategori
        ]);

        \Illuminate\Support\Facades\Cache::forget('site_kategoris');

        return redirect()->route('admin.kategori.index')->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function update(Request $request, Kategori $kategori)
    {
        $request->merge([
            'nama_kategori' => is_string($request->nama_kategori) ? trim($request->nama_kategori) : $request->nama_kategori,
        ]);

        $request->validate([
            'nama_kategori' => 'required|string|min:2|max:100|unique:kategoris,nama_kategori,' . $kategori->id,
        ], [
            'nama_kategori.required' => 'Nama kategori wajib diisi.',
            'nama_kategori.min' => 'Nama kategori minimal 2 karakter.',
            'nama_kategori.max' => 'Nama kategori maksimal 100 karakter.',
            'nama_kategori.unique' => 'Nama kategori sudah terdaftar.',
        ]);

        $kategori->update([
            'nama_kategori' => $request->nama_kategori
        ]);

        \Illuminate\Support\Facades\Cache::forget('site_kategoris');

        return redirect()->route('admin.kategori.index')->with('success', 'Kategori berhasil diupdate.');
    }

    public function destroy(Kategori $kategori)
    {
        if ($kategori->produks()->exists()) {
            return redirect()->route('admin.kategori.index')->with('error', 'Kategori "' . $kategori->nama_kategori . '" tidak dapat dihapus karena masih digunakan oleh produk.');
        }

        $kategori->delete();

        \Illuminate\Support\Facades\Cache::forget('site_kategoris');

        return redirect()->route('admin.kategori.index')->with('success', 'Kategori berhasil dihapus.');
    }
}
