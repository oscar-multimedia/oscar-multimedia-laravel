<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kontaks', function (Blueprint $table) {
            $table->unsignedInteger('shipping_flat_rate')->default(0)->after('qris_image_path');
            $table->unsignedInteger('free_shipping_min_subtotal')->nullable()->after('shipping_flat_rate');
            $table->json('shipping_zones')->nullable()->after('free_shipping_min_subtotal');
        });
    }

    public function down(): void
    {
        Schema::table('kontaks', function (Blueprint $table) {
            $table->dropColumn([
                'shipping_flat_rate',
                'free_shipping_min_subtotal',
                'shipping_zones',
            ]);
        });
    }
};
