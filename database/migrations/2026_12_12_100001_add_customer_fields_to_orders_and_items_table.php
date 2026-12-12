<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('customer_id')->nullable()->after('created_by')->constrained('users')->nullOnDelete();
            $table->string('customer_email')->nullable()->after('customer_phone');
            $table->timestamp('stock_deducted_at')->nullable()->after('paid_amount');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->string('design_file_path')->nullable()->after('notes');
            $table->string('design_link', 500)->nullable()->after('design_file_path');
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn(['design_file_path', 'design_link']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('customer_id');
            $table->dropColumn(['customer_email', 'stock_deducted_at']);
        });
    }
};
