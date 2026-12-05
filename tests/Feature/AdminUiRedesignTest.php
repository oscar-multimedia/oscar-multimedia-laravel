<?php

use App\Models\Kategori;
use App\Models\Order;
use App\Models\Produk;
use App\Models\User;
use Database\Seeders\AdminDemoSeeder;

test('redesigned dashboard, product index with filters, and order pages render cleanly', function () {
    $this->seed(AdminDemoSeeder::class);
    $admin = User::where('role', 'admin')->firstOrFail();

    // 1. Dashboard
    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertStatus(200)
        ->assertSee('admin-theme.css')
        ->assertSee('Ringkasan Operasional')
        ->assertSee('Peringatan Stok Menipis')
        ->assertSee('Pesanan Terbaru');

    // 2. Produk & Jasa dengan filter search & type
    $this->actingAs($admin)
        ->get(route('admin.produk.index', ['search' => 'Tinta', 'type' => 'product']))
        ->assertStatus(200)
        ->assertSee('Tinta Epson 003 Hitam 65ml')
        ->assertDontSee('Jasa Desain Logo UMKM');

    // Empty state produk saat search tidak cocok
    $this->actingAs($admin)
        ->get(route('admin.produk.index', ['search' => 'TidakAdaItemIni123']))
        ->assertStatus(200)
        ->assertSee('Belum ada produk atau jasa');

    // 3. Orders index & show
    $this->actingAs($admin)
        ->get(route('admin.orders.index'))
        ->assertStatus(200)
        ->assertSee('ORD-DEMO-0001');

    $order = Order::where('order_number', 'ORD-DEMO-0001')->firstOrFail();
    $this->actingAs($admin)
        ->get(route('admin.orders.show', $order))
        ->assertStatus(200)
        ->assertSee('Rincian Item Pesanan')
        ->assertSee('Riwayat Pembayaran');
});
