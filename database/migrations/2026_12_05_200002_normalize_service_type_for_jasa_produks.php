<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('produks') || !Schema::hasColumn('produks', 'type')) {
            return;
        }

        $query = DB::table('produks')
            ->where('type', 'product')
            ->where(function ($q) {
                $q->whereRaw('LOWER(nama_produk) LIKE ?', ['jasa %'])
                    ->orWhereRaw('LOWER(nama_produk) LIKE ?', ['% jasa %'])
                    ->orWhereRaw('LOWER(nama_produk) LIKE ?', ['servis %'])
                    ->orWhereRaw('LOWER(nama_produk) LIKE ?', ['service %'])
                    ->orWhereRaw('LOWER(nama_produk) LIKE ?', ['install ulang%']);
            });

        if (Schema::hasTable('stock_movements')) {
            $query->whereNotExists(function ($sub) {
                $sub->select(DB::raw(1))
                    ->from('stock_movements')
                    ->whereColumn('stock_movements.produk_id', 'produks.id');
            });
        }

        $query->update([
            'type' => 'service',
            'stock' => 0,
            'min_stock' => 0,
        ]);
    }

    public function down(): void
    {
        // Data normalization only
    }
};
