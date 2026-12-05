<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kategori;
use App\Models\Produk;
use App\Models\StockOpname;
use App\Services\StockOpnameService;
use Illuminate\Http\Request;

class StockOpnameController extends Controller
{
    public function index()
    {
        $opnames = StockOpname::with('user')->latest()->paginate(15);
        $kategoris = Kategori::orderBy('nama_kategori')->get();
        $physicalProducts = Produk::where('type', 'product')->orderBy('nama_produk')->get();

        return view('admin.stock-opnames.index', compact('opnames', 'kategoris', 'physicalProducts'));
    }

    public function store(Request $request, StockOpnameService $service)
    {
        $data = $request->validate([
            'opname_date' => 'required|date',
            'scope' => 'nullable|in:full,partial',
            'kategori_id' => 'required_if:scope,partial|nullable|integer|exists:kategoris,id',
            'produk_ids' => 'nullable|array',
            'produk_ids.*' => 'integer|exists:produks,id',
            'notes' => 'nullable|string|max:1000',
        ], [
            'opname_date.required' => 'Tanggal stock opname wajib diisi.',
            'opname_date.date' => 'Format tanggal stock opname tidak valid.',
            'kategori_id.required_if' => 'Pilih kategori terlebih dahulu untuk cakupan Stock Opname parsial.',
            'kategori_id.exists' => 'Kategori yang dipilih tidak ditemukan.',
        ]);

        $opname = $service->createDraft($request->user(), $data);

        return redirect()->route('admin.stock-opnames.show', $opname)
            ->with('success', "Sesi Stock Opname {$opname->opname_number} berhasil dibuat.");
    }

    public function show(StockOpname $opname)
    {
        $opname->load(['user', 'items.produk']);

        $matchedCount = $opname->items->where('difference', 0)->count();
        $varianceCount = $opname->items->where('difference', '!=', 0)->count();
        $totalVarianceValue = $opname->items->sum(fn($item) => $item->variance_value);

        return view('admin.stock-opnames.show', compact('opname', 'matchedCount', 'varianceCount', 'totalVarianceValue'));
    }

    public function update(Request $request, StockOpname $opname, StockOpnameService $service)
    {
        $data = $request->validate([
            'items' => 'required|array',
            'items.*.physical_stock' => 'required|integer|min:0|max:1000000',
            'items.*.reason' => 'nullable|in:damaged,lost,miscounted,bonus_supplier,other',
            'items.*.notes' => 'nullable|string|max:255',
        ], [
            'items.*.physical_stock.required' => 'Stok fisik wajib diisi.',
            'items.*.physical_stock.integer' => 'Stok fisik harus berupa angka bulat.',
            'items.*.physical_stock.min' => 'Stok fisik tidak boleh bernilai negatif.',
            'items.*.physical_stock.max' => 'Stok fisik melebihi batas maksimum.',
        ]);

        $service->updateItems($opname, $data['items']);

        return redirect()->route('admin.stock-opnames.show', $opname)
            ->with('success', 'Hasil hitung fisik berhasil disimpan.');
    }

    public function finalize(Request $request, StockOpname $opname, StockOpnameService $service)
    {
        $service->finalize($opname, $request->user());

        return redirect()->route('admin.stock-opnames.show', $opname)
            ->with('success', 'Stock Opname difinalisasi dan stok barang telah disesuaikan.');
    }

    public function exportCsv(StockOpname $opname)
    {
        $opname->load('items.produk');
        $filename = "stock-opname-{$opname->opname_number}.csv";

        return response()->streamDownload(function () use ($opname) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Produk', 'SKU', 'Stok Sistem', 'Stok Fisik', 'Selisih', 'HPP', 'Nilai Selisih', 'Alasan', 'Catatan',
            ]);

            foreach ($opname->items as $item) {
                fputcsv($handle, [
                    $item->produk?->nama_produk ?? '-',
                    $item->produk?->sku ?? '-',
                    $item->system_stock,
                    $item->physical_stock,
                    $item->difference,
                    $item->unit_cost,
                    $item->variance_value,
                    $item->reason ?? '-',
                    $item->notes ?? '',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
