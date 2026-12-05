<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('produks', function (Blueprint $table) {
            $table->string('type', 20)->default('product')->after('kategori_id');
            $table->string('sku', 64)->nullable()->unique()->after('type');
            $table->unsignedInteger('cost_price')->default(0)->after('harga');
            $table->integer('stock')->default(0)->after('cost_price');
            $table->integer('min_stock')->default(0)->after('stock');
            $table->boolean('is_active')->default(true)->after('min_stock');
        });

        $serviceCategoryIds = DB::table('kategoris')
            ->where(function ($query) {
                $query->whereRaw('LOWER(nama_kategori) LIKE ?', ['%desain%'])
                    ->orWhereRaw('LOWER(nama_kategori) LIKE ?', ['%printing%']);
            })
            ->pluck('id');

        if ($serviceCategoryIds->isNotEmpty()) {
            DB::table('produks')
                ->whereIn('kategori_id', $serviceCategoryIds)
                ->update(['type' => 'service']);
        }
    }

    public function down(): void
    {
        Schema::table('produks', function (Blueprint $table) {
            $table->dropUnique(['sku']);
            $table->dropColumn(['type', 'sku', 'cost_price', 'stock', 'min_stock', 'is_active']);
        });
    }
};
