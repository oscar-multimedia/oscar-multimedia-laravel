<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Produk;
use App\Models\StockMovement;
use App\Services\InventoryService;
use Illuminate\Http\Request;

class StockMovementController extends Controller
{
    public function index(Request $request)
    {
        $movements = $this->filteredQuery($request)->paginate(25)->withQueryString();
        $produks = Produk::where('type', 'product')->orderBy('nama_produk')->get();

        return view('admin.stock-movements.index', compact('movements', 'produks'));
    }

    public function restock(Request $request, InventoryService $service)
    {
        $data = $request->validate([
            'produk_id' => 'required|integer|exists:produks,id',
            'quantity' => 'required|integer|min:1|max:100000',
            'unit_cost' => 'nullable|integer|min:0|max:1000000000',
            'notes' => 'nullable|string|max:255',
        ], [
            'produk_id.required' => 'Barang fisik wajib dipilih.',
            'produk_id.exists' => 'Barang fisik tidak ditemukan.',
            'quantity.required' => 'Jumlah masuk wajib diisi.',
            'quantity.integer' => 'Jumlah masuk harus berupa angka bulat.',
            'quantity.min' => 'Jumlah masuk minimal 1.',
            'quantity.max' => 'Jumlah masuk maksimal 100.000.',
            'unit_cost.integer' => 'HPP baru harus berupa angka bulat.',
            'unit_cost.min' => 'HPP baru tidak boleh bernilai negatif.',
            'unit_cost.max' => 'HPP baru melebihi batas maksimum.',
        ]);

        $produk = Produk::findOrFail($data['produk_id']);
        $service->restock(
            $produk,
            $request->user(),
            (int) $data['quantity'],
            isset($data['unit_cost']) && $data['unit_cost'] !== '' ? (int) $data['unit_cost'] : null,
            $data['notes'] ?? null
        );

        return redirect()->route('admin.stock-movements.index')
            ->with('success', "Restock {$produk->nama_produk} (+{$data['quantity']}) berhasil dicatat.");
    }

    public function exportCsv(Request $request)
    {
        $movements = $this->filteredQuery($request)->get();
        $filename = 'kartu-stok-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($movements) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, ['Waktu', 'Produk', 'SKU', 'Tipe Mutasi', 'Perubahan', 'Stok Sebelum', 'Stok Sesudah', 'HPP', 'Petugas', 'Keterangan']);

            foreach ($movements as $move) {
                fputcsv($handle, [
                    $move->created_at->format('Y-m-d H:i:s'),
                    $move->produk?->nama_produk ?? '-',
                    $move->produk?->sku ?? '-',
                    $move->type,
                    $move->quantity,
                    $move->stock_before,
                    $move->stock_after,
                    $move->unit_cost,
                    $move->user?->name ?? '-',
                    $move->notes ?? '',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function filteredQuery(Request $request)
    {
        $query = StockMovement::with(['produk', 'user'])->latest();

        if ($request->filled('produk_id')) {
            $query->where('produk_id', (int) $request->produk_id);
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        return $query;
    }
}
