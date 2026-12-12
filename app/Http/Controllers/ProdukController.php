<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use Illuminate\Http\Request;
use App\Models\Produk;
use Illuminate\Support\Facades\Storage;

class ProdukController extends Controller
{
    public function index(Request $request)
    {
        $query = Produk::with('kategori')->withCount('optionGroups')->latest()->orderByDesc('id');

        if ($request->filled('search')) {
            $pattern = '%' . addcslashes(mb_strtolower(trim($request->search), 'UTF-8'), '%_\\') . '%';
            $query->where(function ($q) use ($pattern) {
                $q->whereRaw('LOWER(nama_produk) LIKE ?', [$pattern])
                    ->orWhereRaw('LOWER(COALESCE(sku, \'\')) LIKE ?', [$pattern]);
            });
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('kategori_id')) {
            $query->where('kategori_id', (int) $request->kategori_id);
        }

        $produks = $query->paginate(10)->withQueryString();
        $kategoris = Kategori::orderBy('nama_kategori')->get();

        return view('admin.produk.index', compact('produks', 'kategoris'));
    }

    public function store(Request $request)
    {
        $cleanSku = is_string($request->sku) ? trim($request->sku) : null;
        $request->merge([
            'nama_produk' => is_string($request->nama_produk) ? trim($request->nama_produk) : $request->nama_produk,
            'sku' => $cleanSku !== '' ? $cleanSku : null,
        ]);

        $data = $request->validate([
            'nama_produk' => 'required|string|min:2|max:255',
            'kategori_id' => 'required|integer|exists:kategoris,id',
            'type' => 'nullable|in:product,service',
            'sku' => 'nullable|string|max:64|unique:produks,sku',
            'harga' => 'nullable|integer|min:0|max:1000000000',
            'cost_price' => 'nullable|integer|min:0|max:1000000000',
            'stock' => 'nullable|integer|min:0|max:1000000',
            'min_stock' => 'nullable|integer|min:0|max:1000000',
            'is_active' => 'nullable|boolean',
            'needs_design' => 'nullable|boolean',
            'deskripsi' => 'nullable|string|max:5000',
            'foto' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:4096',
        ], [
            'nama_produk.required' => 'Nama produk / jasa wajib diisi.',
            'nama_produk.min' => 'Nama produk / jasa minimal 2 karakter.',
            'kategori_id.required' => 'Kategori wajib dipilih.',
            'kategori_id.exists' => 'Kategori yang dipilih tidak ditemukan.',
            'sku.unique' => 'SKU sudah digunakan oleh item lain.',
            'harga.integer' => 'Harga jual harus berupa angka bulat.',
            'harga.min' => 'Harga jual tidak boleh bernilai negatif.',
            'harga.max' => 'Harga jual melebihi batas maksimum.',
            'cost_price.integer' => 'HPP / Modal harus berupa angka bulat.',
            'cost_price.min' => 'HPP / Modal tidak boleh bernilai negatif.',
            'cost_price.max' => 'HPP / Modal melebihi batas maksimum.',
            'stock.integer' => 'Stok harus berupa angka bulat.',
            'stock.min' => 'Stok tidak boleh bernilai negatif.',
            'stock.max' => 'Jumlah stok melebihi batas maksimum.',
            'min_stock.integer' => 'Stok minimum harus berupa angka bulat.',
            'min_stock.min' => 'Stok minimum tidak boleh bernilai negatif.',
            'foto.image' => 'File foto harus berupa gambar.',
            'foto.max' => 'Ukuran foto maksimal adalah 4MB.',
            'foto.mimes' => 'Format foto harus jpeg, png, jpg, atau webp.',
        ]);

        $data['type'] = $data['type'] ?? 'product';
        $data['harga'] = !empty($data['harga']) ? (int)$data['harga'] : 0;
        $data['cost_price'] = (int)($data['cost_price'] ?? 0);
        $data['is_active'] = $request->boolean('is_active', true);
        $data['needs_design'] = $request->has('needs_design')
            ? $request->boolean('needs_design')
            : ($data['type'] === 'service');

        if ($data['type'] === 'service') {
            $data['stock'] = 0;
            $data['min_stock'] = 0;
        } else {
            $data['stock'] = (int)($data['stock'] ?? 0);
            $data['min_stock'] = (int)($data['min_stock'] ?? 0);
        }

        if ($request->hasFile('foto')) {
            $data['foto'] = $request->file('foto')->store('produk', 'cloudinary');
        }

        $produk = Produk::create($data);
        $this->clearProductCache($produk->kategori_id);

        return redirect()->route('admin.produk.index')->with('success', 'Produk berhasil ditambahkan');
    }

    public function update(Request $request, Produk $produk)
    {
        $oldKategoriId = $produk->kategori_id;
        $cleanSku = is_string($request->sku) ? trim($request->sku) : null;
        $request->merge([
            'nama_produk' => is_string($request->nama_produk) ? trim($request->nama_produk) : $request->nama_produk,
            'sku' => $cleanSku !== '' ? $cleanSku : null,
        ]);

        $data = $request->validate([
            'nama_produk' => 'required|string|min:2|max:255',
            'kategori_id' => 'required|integer|exists:kategoris,id',
            'type' => 'nullable|in:product,service',
            'sku' => 'nullable|string|max:64|unique:produks,sku,' . $produk->id,
            'harga' => 'nullable|integer|min:0|max:1000000000',
            'cost_price' => 'nullable|integer|min:0|max:1000000000',
            'stock' => 'nullable|integer|min:0|max:1000000',
            'min_stock' => 'nullable|integer|min:0|max:1000000',
            'is_active' => 'nullable|boolean',
            'needs_design' => 'nullable|boolean',
            'deskripsi' => 'nullable|string|max:5000',
            'foto' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:4096',
        ], [
            'nama_produk.required' => 'Nama produk / jasa wajib diisi.',
            'nama_produk.min' => 'Nama produk / jasa minimal 2 karakter.',
            'kategori_id.required' => 'Kategori wajib dipilih.',
            'kategori_id.exists' => 'Kategori yang dipilih tidak ditemukan.',
            'sku.unique' => 'SKU sudah digunakan oleh item lain.',
            'harga.integer' => 'Harga jual harus berupa angka bulat.',
            'harga.min' => 'Harga jual tidak boleh bernilai negatif.',
            'harga.max' => 'Harga jual melebihi batas maksimum.',
            'cost_price.integer' => 'HPP / Modal harus berupa angka bulat.',
            'cost_price.min' => 'HPP / Modal tidak boleh bernilai negatif.',
            'cost_price.max' => 'HPP / Modal melebihi batas maksimum.',
            'stock.integer' => 'Stok harus berupa angka bulat.',
            'stock.min' => 'Stok tidak boleh bernilai negatif.',
            'stock.max' => 'Jumlah stok melebihi batas maksimum.',
            'min_stock.integer' => 'Stok minimum harus berupa angka bulat.',
            'min_stock.min' => 'Stok minimum tidak boleh bernilai negatif.',
            'foto.image' => 'File foto harus berupa gambar.',
            'foto.max' => 'Ukuran foto maksimal adalah 4MB.',
            'foto.mimes' => 'Format foto harus jpeg, png, jpg, atau webp.',
        ]);

        $data['type'] = $data['type'] ?? $produk->type ?? 'product';
        $data['harga'] = !empty($data['harga']) ? (int)$data['harga'] : 0;
        $data['cost_price'] = (int)($data['cost_price'] ?? $produk->cost_price ?? 0);
        $data['is_active'] = $request->has('is_active') ? $request->boolean('is_active') : $produk->is_active;
        $data['needs_design'] = $request->has('needs_design') ? $request->boolean('needs_design') : $produk->needs_design;

        if ($data['type'] === 'service') {
            $data['stock'] = 0;
            $data['min_stock'] = 0;
        } else {
            $data['stock'] = (int)($data['stock'] ?? $produk->stock ?? 0);
            $data['min_stock'] = (int)($data['min_stock'] ?? $produk->min_stock ?? 0);
        }

        if ($request->hasFile('foto')) {
            if ($produk->foto) {
                Storage::disk('cloudinary')->delete($produk->foto);
            }
            $data['foto'] = $request->file('foto')->store('produk', 'cloudinary');
        }

        $produk->update($data);
        $this->clearProductCache($oldKategoriId);
        $this->clearProductCache($produk->kategori_id);

        return redirect()->route('admin.produk.index')->with('success', 'Produk berhasil diperbarui');
    }

    public function destroy(Produk $produk)
    {
        $kategoriId = $produk->kategori_id;
        if ($produk->foto) {
            Storage::disk('cloudinary')->delete($produk->foto);
        }
        $produk->delete();
        $this->clearProductCache($kategoriId);

        return redirect()->route('admin.produk.index')->with('success', 'Produk berhasil dihapus');
    }

    private function clearProductCache($kategoriId = null)
    {
        \Illuminate\Support\Facades\Cache::forget('home_highlighted');
        \Illuminate\Support\Facades\Cache::forget('home_recent_photos');
        if ($kategoriId) {
            \Illuminate\Support\Facades\Cache::forget('home_printing_' . $kategoriId);
            \Illuminate\Support\Facades\Cache::forget('home_desain_' . $kategoriId);
        }
    }

    public function katalog(Request $request)
    {
        $kategoris = \Illuminate\Support\Facades\Cache::remember('site_kategoris', 3600, fn() => Kategori::all());

        $query = Produk::with('kategori')->where('is_active', true);

        if ($request->filled('kategori')) {
            $query->where('kategori_id', $request->kategori);
        }

        if ($request->filled('search')) {
            $pattern = '%' . addcslashes(mb_strtolower(trim($request->search), 'UTF-8'), '%_\\') . '%';
            $query->whereRaw('LOWER(nama_produk) LIKE ?', [$pattern]);
        }

        // Terapkan pagination 12 produk per halaman dengan query string terjaga
        $produks = $query->latest()->paginate(12)->withQueryString();

        return view('produk', compact('produks', 'kategoris'));
    }

    public function show(Produk $produk)
    {
        $produk->loadMissing(['kategori', 'optionGroups.values']);

        // Ambil produk terkait dari kategori yang sama, jika kurang ambil produk terbaru lainnya
        $relatedProducts = Produk::with('kategori')
            ->where('is_active', true)
            ->where('kategori_id', $produk->kategori_id)
            ->where('id', '!=', $produk->id)
            ->latest()
            ->take(4)
            ->get();

        if ($relatedProducts->count() < 4) {
            $excludeIds = $relatedProducts->pluck('id')->push($produk->id)->all();
            $additionalProducts = Produk::with('kategori')
                ->where('is_active', true)
                ->whereNotIn('id', $excludeIds)
                ->latest()
                ->take(4 - $relatedProducts->count())
                ->get();
            $relatedProducts = $relatedProducts->merge($additionalProducts);
        }

        return view('detail', compact('produk', 'relatedProducts'));
    }
}