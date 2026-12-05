<?php

use App\Models\Kategori;
use App\Models\Order;
use App\Models\Produk;
use App\Models\StockMovement;
use App\Models\User;

test('admin and staff can access admin routes while customer receives 403', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $staff = User::factory()->staff()->create();
    $customer = User::factory()->customer()->create();

    $this->actingAs($admin)->get(route('dashboard'))->assertStatus(200);
    $this->actingAs($staff)->get(route('admin.orders.index'))->assertStatus(200);
    $this->actingAs($customer)->get(route('dashboard'))->assertStatus(403);
    $this->actingAs($customer)->get(route('admin.orders.index'))->assertStatus(403);
});

test('admin can create product with cost_price and stock, and service normalized to zero stock', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $katComputer = Kategori::firstOrCreate(['nama_kategori' => 'Computer']);

    $this->actingAs($admin)->post(route('admin.produk.store'), [
        'nama_produk' => 'Tinta Epson 003',
        'kategori_id' => $katComputer->id,
        'type' => 'product',
        'sku' => 'TNT-EPS-003',
        'harga' => 95000,
        'cost_price' => 72000,
        'stock' => 20,
        'min_stock' => 5,
        'is_active' => 1,
    ])->assertRedirect(route('admin.produk.index'));

    $this->actingAs($admin)->post(route('admin.produk.store'), [
        'nama_produk' => 'Jasa Servis Laptop',
        'kategori_id' => $katComputer->id,
        'type' => 'service',
        'harga' => 75000,
        'cost_price' => 0,
        'stock' => 50, // harus dinormalisasi 0
        'is_active' => 1,
    ])->assertRedirect(route('admin.produk.index'));

    $product = Produk::where('sku', 'TNT-EPS-003')->firstOrFail();
    $service = Produk::where('nama_produk', 'Jasa Servis Laptop')->firstOrFail();

    expect($product->cost_price)->toBe(72000)
        ->and($product->stock)->toBe(20)
        ->and($service->isService())->toBeTrue()
        ->and($service->stock)->toBe(0);
});

test('manual pos order deducts product stock, supports dp and settlement, and enforces completion gate', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $katComputer = Kategori::firstOrCreate(['nama_kategori' => 'Computer']);
    $katPrinting = Kategori::firstOrCreate(['nama_kategori' => 'Digital Printing']);

    $tinta = Produk::create([
        'nama_produk' => 'Tinta Epson Hitam',
        'kategori_id' => $katComputer->id,
        'type' => 'product',
        'sku' => 'TNT-01',
        'harga' => 100000,
        'cost_price' => 75000,
        'stock' => 10,
        'min_stock' => 2,
        'is_active' => true,
    ]);

    $banner = Produk::create([
        'nama_produk' => 'Cetak Banner',
        'kategori_id' => $katPrinting->id,
        'type' => 'service',
        'harga' => 50000,
        'stock' => 0,
        'is_active' => true,
    ]);

    // Pesanan campuran barang fisik + jasa custom harga + DP awal Rp 100.000
    $response = $this->actingAs($admin)->post(route('admin.orders.store'), [
        'channel' => 'whatsapp',
        'customer_name' => 'Budi',
        'customer_phone' => '08123456789',
        'delivery_method' => 'delivery',
        'shipping_address' => 'Jl. Pemuda 10',
        'discount' => 10000,
        'shipping_cost' => 15000,
        'initial_payment_amount' => 100000,
        'initial_payment_method' => 'transfer',
        'items' => [
            ['produk_id' => $tinta->id, 'quantity' => 2],
            ['produk_id' => $banner->id, 'quantity' => 1, 'unit_price' => 65000, 'notes' => '3x1m'],
        ],
    ]);

    $order = Order::firstOrFail();
    $response->assertRedirect(route('admin.orders.show', $order));

    // Subtotal = (2*100000) + 65000 = 265000; Total = 265000 - 10000 + 15000 = 270000
    expect($order->subtotal)->toBe(265000)
        ->and($order->total)->toBe(270000)
        ->and($order->paid_amount)->toBe(100000)
        ->and($order->remaining_amount)->toBe(170000)
        ->and($order->payment_status)->toBe('partial')
        ->and($tinta->fresh()->stock)->toBe(8)
        ->and(StockMovement::where('type', 'order_out')->count())->toBe(1);

    // Ubah status new -> ready
    $this->actingAs($admin)->patch(route('admin.orders.status', $order), ['status' => 'ready'])->assertRedirect();

    // Selesaikan saat masih partial harus ditolak
    $this->actingAs($admin)->patch(route('admin.orders.status', $order), ['status' => 'completed'])
        ->assertSessionHasErrors('status');

    // Kelebihan bayar harus ditolak
    $this->actingAs($admin)->post(route('admin.orders.payments.store', $order), [
        'amount' => 200000,
        'method' => 'cash',
    ])->assertSessionHasErrors('amount');

    // Catat pelunasan sisa Rp 170.000
    $this->actingAs($admin)->post(route('admin.orders.payments.store', $order), [
        'amount' => 170000,
        'method' => 'cash',
    ])->assertRedirect();

    expect($order->fresh()->payment_status)->toBe('paid')
        ->and($order->fresh()->remaining_amount)->toBe(0);

    // Sekarang status completed berhasil
    $this->actingAs($admin)->patch(route('admin.orders.status', $order), ['status' => 'completed'])->assertRedirect();
    expect($order->fresh()->status)->toBe('completed');

    // Receipt dan Export Excel
    $this->actingAs($admin)->get(route('admin.orders.receipt', $order))->assertStatus(200);
    $export = $this->actingAs($admin)->get(route('admin.orders.export'));
    $export->assertStatus(200);
    expect($export->headers->get('content-type'))
        ->toContain('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
        ->and($export->headers->get('content-disposition'))->toContain('.xlsx');
});

test('insufficient stock rolls back order and cancel releases product stock', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $katComputer = Kategori::firstOrCreate(['nama_kategori' => 'Computer']);

    $mouse = Produk::create([
        'nama_produk' => 'Mouse Wireless',
        'kategori_id' => $katComputer->id,
        'type' => 'product',
        'harga' => 80000,
        'stock' => 3,
        'is_active' => true,
    ]);

    // Gagal jika minta qty > stock
    $this->actingAs($admin)->post(route('admin.orders.store'), [
        'channel' => 'walk_in',
        'customer_name' => 'Siti',
        'delivery_method' => 'pickup',
        'items' => [
            ['produk_id' => $mouse->id, 'quantity' => 5],
        ],
    ])->assertSessionHasErrors('items');

    expect(Order::count())->toBe(0)
        ->and($mouse->fresh()->stock)->toBe(3);

    // Buat order valid qty 2 lalu batalkan
    $this->actingAs($admin)->post(route('admin.orders.store'), [
        'channel' => 'walk_in',
        'customer_name' => 'Siti',
        'delivery_method' => 'pickup',
        'items' => [
            ['produk_id' => $mouse->id, 'quantity' => 2],
        ],
    ]);

    $order = Order::firstOrFail();
    expect($mouse->fresh()->stock)->toBe(1);

    $this->actingAs($admin)->post(route('admin.orders.cancel', $order), [
        'reason' => 'Pelanggan ganti tipe',
    ])->assertRedirect();

    expect($order->fresh()->status)->toBe('cancelled')
        ->and($mouse->fresh()->stock)->toBe(3)
        ->and(StockMovement::where('type', 'order_cancel_in')->count())->toBe(1);
});
