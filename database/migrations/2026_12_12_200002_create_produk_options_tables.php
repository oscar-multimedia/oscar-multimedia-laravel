<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('produk_option_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('produk_id')->constrained('produks')->cascadeOnDelete();
            $table->string('name', 100);
            $table->boolean('is_required')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('produk_option_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('option_group_id')->constrained('produk_option_groups')->cascadeOnDelete();
            $table->string('label', 100);
            $table->unsignedInteger('price_delta')->default(0);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('produk_option_values');
        Schema::dropIfExists('produk_option_groups');
    }
};
