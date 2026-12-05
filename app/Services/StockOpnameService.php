<?php

namespace App\Services;

use App\Models\Produk;
use App\Models\StockMovement;
use App\Models\StockOpname;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StockOpnameService
{
    public function createDraft(User $admin, array $payload): StockOpname
    {
        $scope = $payload['scope'] ?? 'full';

        return DB::transaction(function () use ($admin, $payload, $scope) {
            $query = Produk::where('type', 'product')->orderBy('nama_produk');

            if ($scope === 'partial') {
                if (!empty($payload['kategori_id'])) {
                    $query->where('kategori_id', (int) $payload['kategori_id']);
                }
                if (!empty($payload['produk_ids']) && is_array($payload['produk_ids'])) {
                    $query->whereIn('id', $payload['produk_ids']);
                }
            }

            $products = $query->get();

            if ($products->isEmpty()) {
                throw ValidationException::withMessages([
                    'scope' => 'Tidak ada barang fisik (type=product) yang sesuai cakupan Stock Opname.',
                ]);
            }

            $opname = StockOpname::create([
                'opname_number' => $this->generateOpnameNumber(),
                'user_id' => $admin->id,
                'opname_date' => $payload['opname_date'],
                'scope' => $scope,
                'status' => 'draft',
                'notes' => $payload['notes'] ?? null,
            ]);

            foreach ($products as $product) {
                $opname->items()->create([
                    'produk_id' => $product->id,
                    'system_stock' => $product->stock,
                    'physical_stock' => $product->stock,
                    'difference' => 0,
                    'unit_cost' => $product->cost_price,
                ]);
            }

            return $opname->load('items.produk');
        });
    }

    public function updateItems(StockOpname $opname, array $itemsData): StockOpname
    {
        if (!$opname->isDraft()) {
            throw ValidationException::withMessages([
                'status' => 'Hanya Stock Opname berstatus draft yang dapat diubah.',
            ]);
        }

        return DB::transaction(function () use ($opname, $itemsData) {
            $existingItems = $opname->items()->get()->keyBy('id');

            foreach ($itemsData as $itemId => $payload) {
                $item = $existingItems->get($itemId);
                if (!$item) {
                    continue;
                }

                $physical = (int) $payload['physical_stock'];
                $item->update([
                    'physical_stock' => $physical,
                    'difference' => $physical - $item->system_stock,
                    'reason' => $payload['reason'] ?? null,
                    'notes' => $payload['notes'] ?? null,
                ]);
            }

            return $opname->fresh('items.produk');
        });
    }

    public function finalize(StockOpname $opname, User $admin): StockOpname
    {
        return DB::transaction(function () use ($opname, $admin) {
            $lockedOpname = StockOpname::with('items')
                ->where('id', $opname->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (!$lockedOpname->isDraft()) {
                throw ValidationException::withMessages([
                    'status' => 'Stock Opname sudah difinalisasi atau dibatalkan.',
                ]);
            }

            foreach ($lockedOpname->items as $item) {
                if ($item->difference === 0) {
                    continue;
                }

                $produk = Produk::where('id', $item->produk_id)->lockForUpdate()->first();
                if (!$produk || !$produk->isProduct()) {
                    continue;
                }

                $before = $produk->stock;
                $after = max(0, $before + $item->difference);
                $actualChange = $after - $before;

                $produk->update(['stock' => $after]);

                $reasonText = $item->reason ? "[{$item->reason}] " : '';
                StockMovement::create([
                    'produk_id' => $produk->id,
                    'user_id' => $admin->id,
                    'type' => 'opname_adjustment',
                    'quantity' => $actualChange,
                    'stock_before' => $before,
                    'stock_after' => $after,
                    'unit_cost' => $item->unit_cost,
                    'reference_type' => StockOpname::class,
                    'reference_id' => $lockedOpname->id,
                    'notes' => $reasonText . ($item->notes ?: "Penyesuaian Stock Opname {$lockedOpname->opname_number}"),
                ]);
            }

            $lockedOpname->update([
                'status' => 'finalized',
                'finalized_at' => now(),
            ]);

            return $lockedOpname->fresh('items.produk');
        });
    }

    private function generateOpnameNumber(): string
    {
        do {
            $code = 'SO-' . now()->format('Ym') . '-' . strtoupper(Str::random(5));
        } while (StockOpname::where('opname_number', $code)->exists());

        return $code;
    }
}
