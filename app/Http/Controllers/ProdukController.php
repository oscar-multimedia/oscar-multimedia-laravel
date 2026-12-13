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
        $merge = [
            'nama_produk' => is_string($request->nama_produk) ? trim($request->nama_produk) : $request->nama_produk,
            'sku' => $cleanSku !== '' ? $cleanSku : null,
        ];
        if ($request->has('price_tiers')) {
            $merge['price_tiers'] = $this->filterSubmittedPriceTiers($request->input('price_tiers'));
        }
        $request->merge($merge);

        $data = $request->validate([
            'nama_produk' => 'required|string|min:2|max:255',
            'kategori_id' => 'required|integer|exists:kategoris,id',
            'type' => 'nullable|in:product,service',
            'sku' => 'nullable|string|max:64|unique:produks,sku',
            'harga' => 'nullable|integer|min:0|max:1000000000',
            'pricing_mode' => 'nullable|in:unit,area_m2,pages,sheet_fit',
            'unit_label' => 'nullable|string|max:30',
            'min_order_qty' => 'nullable|integer|min:1|max:10000',
            'qty_step' => 'nullable|integer|min:1|max:10000',
            'min_area_m2' => 'nullable|numeric|min:0.01|max:100',
            'price_tiers' => 'nullable|array|max:20',
            'price_tiers.*.min_qty' => 'required|integer|min:1|max:10000|distinct',
            'price_tiers.*.unit_price' => 'required|integer|min:0|max:1000000000',
            'cost_price' => 'nullable|integer|min:0|max:1000000000',
            'stock' => 'nullable|integer|min:0|max:1000000',
            'min_stock' => 'nullable|integer|min:0|max:1000000',
            'is_active' => 'nullable|boolean',
            'needs_design' => 'nullable|boolean',
            'deskripsi' => 'nullable|string|max:5000',
            'foto' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:4096',
        ], $this->validationMessages());

        $data['type'] = $data['type'] ?? 'product';
        $data['harga'] = !empty($data['harga']) ? (int)$data['harga'] : 0;
        $data['pricing_mode'] = $data['pricing_mode'] ?? 'unit';
        $unitLabel = trim((string) ($data['unit_label'] ?? ''));
        $data['unit_label'] = $unitLabel !== '' ? $unitLabel : 'item';
        $data['min_order_qty'] = (int) ($data['min_order_qty'] ?? 1);
        $data['qty_step'] = (int) ($data['qty_step'] ?? 1);
        $data['min_area_m2'] = isset($data['min_area_m2']) ? round((float) $data['min_area_m2'], 2) : 1.00;
        $data['price_tiers'] = $this->normalizeTiersInput($data['price_tiers'] ?? []);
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
        $merge = [
            'nama_produk' => is_string($request->nama_produk) ? trim($request->nama_produk) : $request->nama_produk,
            'sku' => $cleanSku !== '' ? $cleanSku : null,
        ];
        if ($request->has('price_tiers')) {
            $merge['price_tiers'] = $this->filterSubmittedPriceTiers($request->input('price_tiers'));
        }
        $request->merge($merge);

        $data = $request->validate([
            'nama_produk' => 'required|string|min:2|max:255',
            'kategori_id' => 'required|integer|exists:kategoris,id',
            'type' => 'nullable|in:product,service',
            'sku' => 'nullable|string|max:64|unique:produks,sku,' . $produk->id,
            'harga' => 'nullable|integer|min:0|max:1000000000',
            'pricing_mode' => 'nullable|in:unit,area_m2,pages,sheet_fit',
            'unit_label' => 'nullable|string|max:30',
            'min_order_qty' => 'nullable|integer|min:1|max:10000',
            'qty_step' => 'nullable|integer|min:1|max:10000',
            'min_area_m2' => 'nullable|numeric|min:0.01|max:100',
            'price_tiers' => 'nullable|array|max:20',
            'price_tiers.*.min_qty' => 'required|integer|min:1|max:10000|distinct',
            'price_tiers.*.unit_price' => 'required|integer|min:0|max:1000000000',
            'cost_price' => 'nullable|integer|min:0|max:1000000000',
            'stock' => 'nullable|integer|min:0|max:1000000',
            'min_stock' => 'nullable|integer|min:0|max:1000000',
            'is_active' => 'nullable|boolean',
            'needs_design' => 'nullable|boolean',
            'deskripsi' => 'nullable|string|max:5000',
            'foto' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:4096',
        ], $this->validationMessages());

        $data['type'] = $data['type'] ?? $produk->type ?? 'product';
        $data['harga'] = !empty($data['harga']) ? (int)$data['harga'] : 0;
        $data['pricing_mode'] = ($request->has('pricing_mode') && $data['pricing_mode'] !== null)
            ? $data['pricing_mode']
            : ($produk->pricing_mode ?? 'unit');
        if ($request->has('unit_label')) {
            $unitLabel = trim((string) ($data['unit_label'] ?? ''));
            $data['unit_label'] = $unitLabel !== '' ? $unitLabel : 'item';
        } else {
            $data['unit_label'] = $produk->unit_label ?? 'item';
        }
        $data['min_order_qty'] = $request->filled('min_order_qty')
            ? (int) $data['min_order_qty']
            : ($produk->min_order_qty ?? 1);
        $data['qty_step'] = $request->filled('qty_step')
            ? (int) $data['qty_step']
            : ($produk->qty_step ?? 1);
        $data['min_area_m2'] = $request->filled('min_area_m2')
            ? round((float) $data['min_area_m2'], 2)
            : ($produk->min_area_m2 ?? 1.00);
        if ($request->boolean('_has_price_tiers') || $request->has('price_tiers')) {
            $data['price_tiers'] = $this->normalizeTiersInput($data['price_tiers'] ?? []);
        } else {
            unset($data['price_tiers']);
        }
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

    private function filterSubmittedPriceTiers(mixed $rawTiers): array
    {
        if (!is_array($rawTiers)) {
            return [];
        }

        $filtered = [];
        foreach ($rawTiers as $row) {
            if (!is_array($row)) {
                continue;
            }
            $minQty = $row['min_qty'] ?? null;
            $unitPrice = $row['unit_price'] ?? null;
            if (($minQty === null || $minQty === '') && ($unitPrice === null || $unitPrice === '')) {
                continue;
            }
            $filtered[] = [
                'min_qty' => $minQty,
                'unit_price' => $unitPrice,
            ];
        }

        return $filtered;
    }

    private function normalizeTiersInput(?array $tiers): ?array
    {
        if (empty($tiers)) {
            return null;
        }

        $normalized = [];
        foreach ($tiers as $row) {
            if (!is_array($row) || !isset($row['min_qty'], $row['unit_price'])) {
                continue;
            }
            $normalized[] = [
                'min_qty' => (int) $row['min_qty'],
                'unit_price' => (int) $row['unit_price'],
            ];
        }

        if (empty($normalized)) {
            return null;
        }

        usort($normalized, fn (array $a, array $b) => $a['min_qty'] <=> $b['min_qty']);

        return $normalized;
    }

    private function validationMessages(): array
    {
        return [
            'nama_produk.required' => 'Nama produk / jasa wajib diisi.',
            'nama_produk.min' => 'Nama produk / jasa minimal 2 karakter.',
            'kategori_id.required' => 'Kategori wajib dipilih.',
            'kategori_id.exists' => 'Kategori yang dipilih tidak ditemukan.',
            'sku.unique' => 'SKU sudah digunakan oleh item lain.',
            'harga.integer' => 'Harga jual harus berupa angka bulat.',
            'harga.min' => 'Harga jual tidak boleh bernilai negatif.',
            'harga.max' => 'Harga jual melebihi batas maksimum.',
            'pricing_mode.in' => 'Mode hitung harga tidak valid.',
            'unit_label.max' => 'Satuan tampil maksimal 30 karakter.',
            'min_order_qty.integer' => 'Minimal order harus berupa angka bulat.',
            'min_order_qty.min' => 'Minimal order paling sedikit 1.',
            'min_order_qty.max' => 'Minimal order maksimal 10.000.',
            'qty_step.integer' => 'Kelipatan jumlah harus berupa angka bulat.',
            'qty_step.min' => 'Kelipatan jumlah paling sedikit 1.',
            'qty_step.max' => 'Kelipatan jumlah maksimal 10.000.',
            'min_area_m2.numeric' => 'Minimal luas harus berupa angka.',
            'min_area_m2.min' => 'Minimal luas paling sedikit 0,01 m2.',
            'min_area_m2.max' => 'Minimal luas maksimal 100 m2.',
            'price_tiers.max' => 'Maksimal 20 tingkatan harga grosir.',
            'price_tiers.*.min_qty.required' => 'Minimal jumlah pada harga grosir wajib diisi.',
            'price_tiers.*.min_qty.integer' => 'Minimal jumlah pada harga grosir harus berupa angka bulat.',
            'price_tiers.*.min_qty.min' => 'Minimal jumlah pada harga grosir paling sedikit 1.',
            'price_tiers.*.min_qty.max' => 'Minimal jumlah pada harga grosir maksimal 10.000.',
            'price_tiers.*.min_qty.distinct' => 'Minimal jumlah pada tingkatan harga grosir tidak boleh sama.',
            'price_tiers.*.unit_price.required' => 'Harga satuan pada harga grosir wajib diisi.',
            'price_tiers.*.unit_price.integer' => 'Harga satuan pada harga grosir harus berupa angka bulat.',
            'price_tiers.*.unit_price.min' => 'Harga satuan pada harga grosir tidak boleh negatif.',
            'price_tiers.*.unit_price.max' => 'Harga satuan pada harga grosir melebihi batas maksimum.',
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
        ];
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