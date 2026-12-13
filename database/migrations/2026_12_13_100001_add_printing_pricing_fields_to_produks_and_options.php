<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('produks', function (Blueprint $table) {
            $table->string('pricing_mode', 20)->default('unit')->after('harga');
            $table->string('unit_label', 30)->default('item')->after('pricing_mode');
            $table->unsignedInteger('min_order_qty')->default(1)->after('unit_label');
            $table->unsignedInteger('qty_step')->default(1)->after('min_order_qty');
            $table->decimal('min_area_m2', 6, 2)->default(1.00)->after('qty_step');
            $table->json('price_tiers')->nullable()->after('min_area_m2');
        });

        Schema::table('produk_option_groups', function (Blueprint $table) {
            $table->string('price_basis', 20)->default('per_unit')->after('is_required');
        });
    }

    public function down(): void
    {
        Schema::table('produk_option_groups', function (Blueprint $table) {
            $table->dropColumn('price_basis');
        });

        Schema::table('produks', function (Blueprint $table) {
            $table->dropColumn([
                'pricing_mode',
                'unit_label',
                'min_order_qty',
                'qty_step',
                'min_area_m2',
                'price_tiers',
            ]);
        });
    }
};
