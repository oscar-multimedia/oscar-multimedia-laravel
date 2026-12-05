<?php

use App\Models\Kategori;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderPayment;
use App\Models\Produk;
use App\Models\StockMovement;
use App\Models\StockOpname;
use App\Models\StockOpnameItem;
use App\Models\User;
use Database\Seeders\AdminDemoSeeder;

test('admin can restock physical product and cannot restock service', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $katComputer = Kategori::firstOrCreate(['nama_kategori' => 'Computer']);

    $product = Produk::create([
        'nama_produk' => 'Tinta Epson 003',
        'kategori_id' => $katComputer->id,
        'type' => 'product',
        'sku' => 'TNT-003',
        'harga' => 95000,
        'cost_price' => 70000,
        'stock' => 5,
        'min_stock' => 3,
        'is_active' => true,
    ]);

    $service = Produk::create([
        'nama_produk' => 'Servis Laptop',
        'kategori_id' => $katComputer->id,
        'type' => 'service',
        'harga' => 75000,
        'stock' => 0,
        'is_active' => true,
    ]);

    $this->actingAs($admin)->post(route('admin.stock-movements.restock'), [
        'produk_id' => $product->id,
        'quantity' => 10,
        'unit_cost' => 72000,
        'notes' => 'Kulakan supplier',
    ])->assertRedirect(route('admin.stock-movements.index'));

    expect($product->fresh()->stock)->toBe(15)
        ->and($product->fresh()->cost_price)->toBe(72000)
        ->and(StockMovement::where('produk_id', $product->id)->where('type', 'restock_in')->count())->toBe(1);

    $this->actingAs($admin)->post(route('admin.stock-movements.restock'), [
        'produk_id' => $service->id,
        'quantity' => 5,
    ])->assertSessionHasErrors('produk_id');
});

test('stock opname excludes services, supports delta adjustment with concurrent orders, calculates variance value, and locks finalized', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $katComputer = Kategori::firstOrCreate(['nama_kategori' => 'Computer']);
    $katDesain = Kategori::firstOrCreate(['nama_kategori' => 'Desain']);

    $kertas = Produk::create([
        'nama_produk' => 'Kertas Foto A4',
        'kategori_id' => $katComputer->id,
        'type' => 'product',
        'sku' => 'KRT-A4',
        'harga' => 35000,
        'cost_price' => 20000,
        'stock' => 10,
        'min_stock' => 2,
        'is_active' => true,
    ]);

    $logo = Produk::create([
        'nama_produk' => 'Desain Logo',
        'kategori_id' => $katDesain->id,
        'type' => 'service',
        'harga' => 150000,
        'stock' => 0,
        'is_active' => true,
    ]);

    // 1. Buat draft saat stok sistem = 10
    $this->actingAs($admin)->post(route('admin.stock-opnames.store'), [
        'opname_date' => now()->toDateString(),
        'scope' => 'full',
        'notes' => 'Opname bulanan',
    ])->assertRedirect();

    $opname = StockOpname::firstOrFail();
    expect($opname->items()->count())->toBe(1)
        ->and($opname->items()->where('produk_id', $logo->id)->exists())->toBeFalse();

    $item = $opname->items()->firstOrFail();
    expect($item->system_stock)->toBe(10)
        ->and($item->unit_cost)->toBe(20000);

    // 2. Order masuk di tengah proses opname (-2 unit -> stok real menjadi 8)
    $this->actingAs($admin)->post(route('admin.orders.store'), [
        'channel' => 'walk_in',
        'customer_name' => 'Andi',
        'delivery_method' => 'pickup',
        'items' => [['produk_id' => $kertas->id, 'quantity' => 2]],
    ]);
    expect($kertas->fresh()->stock)->toBe(8);

    // 3. Input hitung fisik = 9 (selisih -1, nilai selisih = -20000, reason = damaged)
    $this->actingAs($admin)->put(route('admin.stock-opnames.update', $opname), [
        'items' => [
            $item->id => [
                'physical_stock' => 9,
                'reason' => 'damaged',
                'notes' => '1 pack basah',
            ],
        ],
    ])->assertRedirect();

    $item->refresh();
    expect($item->difference)->toBe(-1)
        ->and($item->variance_value)->toBe(-20000);

    // 4. Finalize menerapkan delta -1 terhadap stok berjalan 8 -> menjadi 7
    $this->actingAs($admin)->post(route('admin.stock-opnames.finalize', $opname))->assertRedirect();

    expect($opname->fresh()->status)->toBe('finalized')
        ->and($kertas->fresh()->stock)->toBe(7);

    $movement = StockMovement::where('type', 'opname_adjustment')->firstOrFail();
    expect($movement->quantity)->toBe(-1)
        ->and($movement->stock_before)->toBe(8)
        ->and($movement->stock_after)->toBe(7)
        ->and($movement->unit_cost)->toBe(20000);

    // 5. Finalized tidak boleh diubah atau difinalisasi ulang
    $this->actingAs($admin)->put(route('admin.stock-opnames.update', $opname), [
        'items' => [$item->id => ['physical_stock' => 50]],
    ])->assertSessionHasErrors('status');

    $this->actingAs($admin)->post(route('admin.stock-opnames.finalize', $opname))
        ->assertSessionHasErrors('status');

    // 6. Export Excel Stock Opname & Kartu Stok
    $xlsxOpname = $this->actingAs($admin)->get(route('admin.stock-opnames.export', $opname));
    $xlsxOpname->assertStatus(200);
    expect($xlsxOpname->headers->get('content-type'))
        ->toContain('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
        ->and($xlsxOpname->headers->get('content-disposition'))->toContain('.xlsx');

    $xlsxMoves = $this->actingAs($admin)->get(route('admin.stock-movements.export'));
    $xlsxMoves->assertStatus(200);
    expect($xlsxMoves->headers->get('content-type'))
        ->toContain('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
        ->and($xlsxMoves->headers->get('content-disposition'))->toContain('.xlsx');
});

test('dashboard renders operational kpis and admin demo seeder is idempotent', function () {
    $this->seed(AdminDemoSeeder::class);
    $this->seed(AdminDemoSeeder::class); // idempotent check

    expect(Kategori::count())->toBe(3)
        ->and(Produk::where('type', 'product')->count())->toBe(5)
        ->and(Produk::where('type', 'service')->count())->toBe(6)
        ->and(Order::count())->toBe(3)
        ->and(OrderItem::count())->toBe(5)
        ->and(OrderPayment::count())->toBe(2)
        ->and(StockOpname::count())->toBe(2)
        ->and(StockOpnameItem::count())->toBe(10);

    $admin = User::where('role', 'admin')->firstOrFail();
    $response = $this->actingAs($admin)->get(route('dashboard'));
    $response->assertStatus(200)
        ->assertSee('Omzet Terbayar')
        ->assertSee('Peringatan Stok Menipis')
        ->assertSee('Flashdisk 32GB USB 3.0')
        ->assertDontSee('Jasa Desain Logo UMKM')
        ->assertDontSee('Jasa Install Ulang &amp; Servis Laptop', false);

    // Mengubah produk jadi jasa menormalisasi stok=0 & min_stock=0 dan menghilangkannya dari peringatan stok
    $flashdisk = Produk::where('nama_produk', 'Flashdisk 32GB USB 3.0')->firstOrFail();
    $this->actingAs($admin)->put(route('admin.produk.update', $flashdisk), [
        'nama_produk' => $flashdisk->nama_produk,
        'kategori_id' => $flashdisk->kategori_id,
        'type' => 'service',
        'harga' => $flashdisk->harga,
        'stock' => 2,
        'min_stock' => 5,
    ])->assertRedirect(route('admin.produk.index'));

    expect($flashdisk->fresh()->type)->toBe('service')
        ->and($flashdisk->fresh()->stock)->toBe(0)
        ->and($flashdisk->fresh()->min_stock)->toBe(0)
        ->and($flashdisk->fresh()->isLowStock())->toBeFalse();

    $this->actingAs($admin)->get(route('dashboard'))
        ->assertStatus(200)
        ->assertDontSee('Flashdisk 32GB USB 3.0');
});
