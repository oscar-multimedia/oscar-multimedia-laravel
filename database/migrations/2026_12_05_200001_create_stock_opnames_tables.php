<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_opnames', function (Blueprint $table) {
            $table->id();
            $table->string('opname_number', 32)->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->date('opname_date');
            $table->string('scope', 20)->default('full'); // full | partial
            $table->string('status', 20)->default('draft'); // draft | finalized | cancelled
            $table->text('notes')->nullable();
            $table->timestamp('finalized_at')->nullable();
            $table->timestamps();
        });

        Schema::create('stock_opname_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_opname_id')->constrained('stock_opnames')->cascadeOnDelete();
            $table->foreignId('produk_id')->constrained('produks')->cascadeOnDelete();
            $table->integer('system_stock');
            $table->integer('physical_stock')->nullable();
            $table->integer('difference')->default(0);
            $table->unsignedInteger('unit_cost')->default(0);
            $table->string('reason', 30)->nullable(); // damaged | lost | miscounted | bonus_supplier | other
            $table->string('notes')->nullable();
            $table->timestamps();

            $table->unique(['stock_opname_id', 'produk_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_opname_items');
        Schema::dropIfExists('stock_opnames');
    }
};
