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
            $table->boolean('needs_design')->default(false)->after('is_active');
        });

        DB::table('produks')->where('type', 'service')->update(['needs_design' => true]);

        Schema::table('order_items', function (Blueprint $table) {
            $table->json('selected_options')->nullable()->after('notes');
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn('selected_options');
        });

        Schema::table('produks', function (Blueprint $table) {
            $table->dropColumn('needs_design');
        });
    }
};
