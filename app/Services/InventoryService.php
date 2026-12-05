<?php

namespace App\Services;

use App\Models\Produk;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryService
{
    public function restock(
        Produk $produk,
        User $admin,
        int $quantity,
        ?int $unitCost = null,
        ?string $notes = null
    ): StockMovement {
        if ($produk->isService()) {
            throw ValidationException::withMessages([
                'produk_id' => 'Item bertipe jasa tidak memiliki stok fisik untuk di-restock.',
            ]);
        }

        if ($quantity < 1) {
            throw ValidationException::withMessages([
                'quantity' => 'Jumlah restock minimal 1.',
            ]);
        }

        return DB::transaction(function () use ($produk, $admin, $quantity, $unitCost, $notes) {
            $locked = Produk::where('id', $produk->id)->lockForUpdate()->firstOrFail();

            $before = $locked->stock;
            $after = $before + $quantity;
            $costSnapshot = $unitCost !== null ? max(0, $unitCost) : $locked->cost_price;

            $updates = ['stock' => $after];
            if ($unitCost !== null) {
                $updates['cost_price'] = $costSnapshot;
            }
            $locked->update($updates);

            return StockMovement::create([
                'produk_id' => $locked->id,
                'user_id' => $admin->id,
                'type' => 'restock_in',
                'quantity' => $quantity,
                'stock_before' => $before,
                'stock_after' => $after,
                'unit_cost' => $costSnapshot,
                'notes' => $notes ?: 'Restock barang masuk',
            ]);
        });
    }

    public function manualAdjustment(Produk $produk, User $admin, int $delta, string $notes): StockMovement
    {
        if ($produk->isService()) {
            throw ValidationException::withMessages([
                'produk_id' => 'Item bertipe jasa tidak memiliki stok fisik.',
            ]);
        }

        return DB::transaction(function () use ($produk, $admin, $delta, $notes) {
            $locked = Produk::where('id', $produk->id)->lockForUpdate()->firstOrFail();

            $before = $locked->stock;
            $after = max(0, $before + $delta);
            $actualDelta = $after - $before;

            $locked->update(['stock' => $after]);

            return StockMovement::create([
                'produk_id' => $locked->id,
                'user_id' => $admin->id,
                'type' => 'manual_adjustment',
                'quantity' => $actualDelta,
                'stock_before' => $before,
                'stock_after' => $after,
                'unit_cost' => $locked->cost_price,
                'notes' => $notes,
            ]);
        });
    }
}
