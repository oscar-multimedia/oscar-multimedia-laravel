<?php

use App\Mail\AdminOrderNotificationMail;
use App\Mail\OrderInvoiceMail;
use App\Models\Kategori;
use App\Models\Kontak;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Produk;
use App\Models\Profile;
use App\Models\User;
use App\Services\AdminTelegramNotifier;
use App\Services\CustomerOrderService;
use Database\Seeders\DemoProductOptionsSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->withoutMiddleware(ThrottleRequests::class);
});

function makePrintingProofPng(string $filename = 'proof.png'): UploadedFile
{
    $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

    return UploadedFile::fake()->createWithContent($filename, $pngBytes);
}

test('area_m2 calculates banner pricing with per_measure, per_unit, per_order, meter unit conversion, min_area clamp, and rejects out-of-range dimensions', function () {
    Storage::fake('cloudinary');

    $customer = User::factory()->customer()->create(['phone' => '081234567890']);
    $kat = Kategori::firstOrCreate(['nama_kategori' => 'Digital Printing']);

    $spanduk = Produk::create([
        'nama_produk' => 'Cetak Spanduk Flexi',
        'kategori_id' => $kat->id,
        'type' => 'service',
        'harga' => 25000,
        'pricing_mode' => 'area_m2',
        'unit_label' => 'm2',
        'min_order_qty' => 1,
        'qty_step' => 1,
        'min_area_m2' => 1.00,
        'stock' => 0,
        'is_active' => true,
        'needs_design' => true,
    ]);

    $bahanGroup = $spanduk->optionGroups()->create([
        'name' => 'Bahan Spanduk',
        'is_required' => true,
        'price_basis' => 'per_measure',
        'sort_order' => 0,
    ]);
    $korea440 = $bahanGroup->values()->create(['label' => 'Flexi Korea 440gr', 'price_delta' => 15000, 'sort_order' => 0]);

    $finishingGroup = $spanduk->optionGroups()->create([
        'name' => 'Finishing',
        'is_required' => true,
        'price_basis' => 'per_unit',
        'sort_order' => 1,
    ]);
    $selongsong = $finishingGroup->values()->create(['label' => 'Selongsong Bambu', 'price_delta' => 2500, 'sort_order' => 0]);

    $desainGroup = $spanduk->optionGroups()->create([
        'name' => 'Jasa Desain',
        'is_required' => false,
        'price_basis' => 'per_order',
        'sort_order' => 2,
    ]);
    $jasaDesain = $desainGroup->values()->create(['label' => 'Tambah Jasa Desain Layout', 'price_delta' => 25000, 'sort_order' => 0]);

    $options = [
        $bahanGroup->id => $korea440->id,
        $finishingGroup->id => $selongsong->id,
        $desainGroup->id => $jasaDesain->id,
    ];

    // 1. 200 x 150 cm (3,00 m2) x 2 pcs -> unit_price = 3 * (25000 + 15000) + 2500 = 122500; subtotal = 122500 * 2 + 25000 = 270000
    $this->actingAs($customer)->post(route('customer.cart.add'), [
        'produk_id' => $spanduk->id,
        'quantity' => 2,
        'dimension_unit' => 'cm',
        'width_cm' => 200,
        'height_cm' => 150,
        'options' => $options,
    ])->assertRedirect();

    $service = app(CustomerOrderService::class);
    $hydrated = $service->hydrateCart(session('customer_cart', []));
    expect($hydrated['items'])->toHaveCount(1)
        ->and($hydrated['items'][0]['measure'])->toBe(3.0)
        ->and($hydrated['items'][0]['unit_price'])->toBe(122500)
        ->and($hydrated['items'][0]['order_delta'])->toBe(25000)
        ->and($hydrated['items'][0]['subtotal'])->toBe(270000)
        ->and($hydrated['items'][0]['spec_summary'])->toBe('200 x 150 cm (3,00 m2)');

    // 2. Unit 'm' input (2 x 1.5 m) resolves to identical 200 x 150 cm and merges into qty 3
    $this->actingAs($customer)->post(route('customer.cart.add'), [
        'produk_id' => $spanduk->id,
        'quantity' => 1,
        'dimension_unit' => 'm',
        'width_cm' => 2,
        'height_cm' => 1.5,
        'options' => $options,
    ])->assertRedirect();

    $hydratedAfterMerge = $service->hydrateCart(session('customer_cart', []));
    expect($hydratedAfterMerge['items'])->toHaveCount(1)
        ->and($hydratedAfterMerge['items'][0]['quantity'])->toBe(3)
        ->and($hydratedAfterMerge['items'][0]['subtotal'])->toBe((122500 * 3) + 25000);

    // 3. min_area_m2 clamp: 50 x 50 cm = 0,25 m2 clamped to 1,00 m2
    session()->forget('customer_cart');
    $this->actingAs($customer)->post(route('customer.cart.add'), [
        'produk_id' => $spanduk->id,
        'quantity' => 1,
        'dimension_unit' => 'cm',
        'width_cm' => 50,
        'height_cm' => 50,
        'options' => [
            $bahanGroup->id => $korea440->id,
            $finishingGroup->id => $selongsong->id,
        ],
    ])->assertRedirect();

    $clamped = $service->hydrateCart(session('customer_cart', []));
    expect($clamped['items'][0]['measure'])->toBe(1.0)
        ->and($clamped['items'][0]['unit_price'])->toBe(42500)
        ->and($clamped['items'][0]['subtotal'])->toBe(42500)
        ->and($clamped['items'][0]['spec_summary'])->toBe('50 x 50 cm (0,25 m2, min. 1,00 m2)');

    // 4. Reject dimensions < 10 cm or > 5000 cm (including meter conversions)
    $invalidCases = [
        ['cm', 9.9, 100, 'width_cm'],
        ['cm', 5001, 100, 'width_cm'],
        ['cm', 100, 9.5, 'height_cm'],
        ['cm', 100, 5000.5, 'height_cm'],
        ['m', 0.05, 1, 'width_cm'],
        ['m', 1, 51, 'height_cm'],
    ];
    foreach ($invalidCases as [$unit, $w, $h, $errorKey]) {
        $this->actingAs($customer)->post(route('customer.cart.add'), [
            'produk_id' => $spanduk->id,
            'quantity' => 1,
            'dimension_unit' => $unit,
            'width_cm' => $w,
            'height_cm' => $h,
            'options' => $options,
        ])->assertSessionHasErrors($errorKey);
    }
});

test('sheet_fit calculates A3+ sheet count, picks best orientation, applies tiers on billable sheets, and enforces physical stock on sheets', function () {
    Storage::fake('cloudinary');
    Mail::fake();

    $admin = User::factory()->create(['role' => 'admin']);
    $customer = User::factory()->customer()->create(['phone' => '081234567890']);
    $kat = Kategori::firstOrCreate(['nama_kategori' => 'Digital Printing']);

    $stikerService = Produk::create([
        'nama_produk' => 'Cetak Stiker A3+',
        'kategori_id' => $kat->id,
        'type' => 'service',
        'harga' => 15000,
        'pricing_mode' => 'sheet_fit',
        'unit_label' => 'lembar A3+',
        'min_order_qty' => 1,
        'qty_step' => 1,
        'price_tiers' => [
            ['min_qty' => 10, 'unit_price' => 12000],
            ['min_qty' => 50, 'unit_price' => 10000],
        ],
        'stock' => 0,
        'is_active' => true,
        'needs_design' => true,
    ]);

    $service = app(CustomerOrderService::class);

    // 1. 5 x 5 cm x 100 pcs -> 40 pcs/lembar -> 3 lembar A3+
    $res5x5 = $service->calculateItemPricing($stikerService, 100, ['measure_delta' => 0, 'unit_delta' => 0, 'order_delta' => 0], [
        'width_cm' => 5,
        'height_cm' => 5,
    ]);
    expect($res5x5['pcs_per_sheet'])->toBe(40)
        ->and($res5x5['billable_qty'])->toBe(3)
        ->and($res5x5['base_rate'])->toBe(15000)
        ->and($res5x5['subtotal'])->toBe(45000)
        ->and($res5x5['spec_summary'])->toBe('5 x 5 cm (40 pcs/lembar, 100 pcs = 3 lembar A3+)');

    // 2. Asymmetric orientation: 10 x 15 cm (orient1 = 3*3 = 9 vs orient2 = 2*4 = 8) & 15 x 10 cm both pick 9 pcs/lembar
    // Also 90 pcs = 10 lembar A3+ hits tier min_qty 10 (12000), NOT tier 50 even though requested_qty is 90
    $res10x15 = $service->calculateItemPricing($stikerService, 90, ['measure_delta' => 0, 'unit_delta' => 0, 'order_delta' => 0], [
        'width_cm' => 10,
        'height_cm' => 15,
    ]);
    $res15x10 = $service->calculateItemPricing($stikerService, 90, ['measure_delta' => 0, 'unit_delta' => 0, 'order_delta' => 0], [
        'width_cm' => 15,
        'height_cm' => 10,
    ]);
    expect($res10x15['pcs_per_sheet'])->toBe(9)
        ->and($res15x10['pcs_per_sheet'])->toBe(9)
        ->and($res10x15['billable_qty'])->toBe(10)
        ->and($res10x15['base_rate'])->toBe(12000)
        ->and($res10x15['subtotal'])->toBe(120000);

    // 3. Reject dimensions exceeding A3+ printable area (31 x 47 cm)
    foreach ([
        [32, 32, 'width_cm'],
        [50, 10, 'width_cm'],
        [10, 50, 'height_cm'],
        [0.5, 5, 'width_cm'],
    ] as [$w, $h, $errorKey]) {
        $this->actingAs($customer)->post(route('customer.cart.add'), [
            'produk_id' => $stikerService->id,
            'quantity' => 10,
            'width_cm' => $w,
            'height_cm' => $h,
        ])->assertSessionHasErrors($errorKey);
    }

    // 4. Physical product (type = 'product') checks & deducts stock based on billable sheets, not sticker pcs
    $physicalSheet = Produk::create([
        'nama_produk' => 'Stiker Vinyl Lembaran Stok 5',
        'kategori_id' => $kat->id,
        'type' => 'product',
        'sku' => 'STK-PHY-5',
        'harga' => 20000,
        'pricing_mode' => 'sheet_fit',
        'unit_label' => 'lembar A3+',
        'stock' => 5,
        'min_stock' => 1,
        'is_active' => true,
        'needs_design' => false,
    ]);

    // 241 pcs at 5x5 (40/sheet) = 7 sheets > 5 stock -> rejected
    $this->actingAs($customer)->post(route('customer.cart.add'), [
        'produk_id' => $physicalSheet->id,
        'quantity' => 241,
        'width_cm' => 5,
        'height_cm' => 5,
    ])->assertSessionHasErrors('quantity');

    // 100 pcs at 5x5 = 3 sheets <= 5 stock -> allowed even though 100 > 5
    $this->actingAs($customer)->post(route('customer.cart.add'), [
        'produk_id' => $physicalSheet->id,
        'quantity' => 100,
        'width_cm' => 5,
        'height_cm' => 5,
    ])->assertRedirect();

    $this->actingAs($customer)->post(route('customer.checkout.store'), [
        'customer_name' => $customer->name,
        'customer_phone' => $customer->phone,
        'delivery_method' => 'pickup',
        'payment_method' => 'qris',
        'proof_image' => makePrintingProofPng('sheet-stock.png'),
    ])->assertRedirect();

    $order = Order::with(['items', 'paymentProofs'])->latest('id')->firstOrFail();
    $item = $order->items->firstOrFail();
    expect($item->quantity)->toBe(3)
        ->and($item->subtotal)->toBe(60000);

    $proof = $order->paymentProofs->firstOrFail();
    $this->actingAs($admin)->post(route('admin.orders.proofs.approve', [$order, $proof]))->assertRedirect();

    expect($physicalSheet->fresh()->stock)->toBe(2);
});

test('pages pricing mode computes per_measure, per_unit, and per_order deltas and rejects invalid page counts', function () {
    $customer = User::factory()->customer()->create(['phone' => '081234567890']);
    $kat = Kategori::firstOrCreate(['nama_kategori' => 'Digital Printing']);

    $buku = Produk::create([
        'nama_produk' => 'Cetak Dokumen & Buku',
        'kategori_id' => $kat->id,
        'type' => 'service',
        'harga' => 500,
        'pricing_mode' => 'pages',
        'unit_label' => 'buku',
        'min_order_qty' => 1,
        'qty_step' => 1,
        'stock' => 0,
        'is_active' => true,
        'needs_design' => true,
    ]);

    $cetakGroup = $buku->optionGroups()->create([
        'name' => 'Jenis Cetak',
        'is_required' => true,
        'price_basis' => 'per_measure',
        'sort_order' => 0,
    ]);
    $fullColor = $cetakGroup->values()->create(['label' => 'Full Color HVS 80gr', 'price_delta' => 1000, 'sort_order' => 0]);

    $jilidGroup = $buku->optionGroups()->create([
        'name' => 'Jilid',
        'is_required' => true,
        'price_basis' => 'per_unit',
        'sort_order' => 1,
    ]);
    $spiral = $jilidGroup->values()->create(['label' => 'Spiral Kawat', 'price_delta' => 12000, 'sort_order' => 0]);

    $coverGroup = $buku->optionGroups()->create([
        'name' => 'Jasa Desain Cover',
        'is_required' => false,
        'price_basis' => 'per_order',
        'sort_order' => 2,
    ]);
    $desainCover = $coverGroup->values()->create(['label' => 'Desain Cover Custom', 'price_delta' => 25000, 'sort_order' => 0]);

    $options = [
        $cetakGroup->id => $fullColor->id,
        $jilidGroup->id => $spiral->id,
        $coverGroup->id => $desainCover->id,
    ];

    // Invalid page counts (< 1, > 2000, non-integer) rejected
    foreach ([0, -10, 2001, '12.5', 'abc'] as $badPages) {
        $this->actingAs($customer)->post(route('customer.cart.add'), [
            'produk_id' => $buku->id,
            'quantity' => 5,
            'page_count' => $badPages,
            'options' => $options,
        ])->assertSessionHasErrors('page_count');
    }

    // 80 halaman x 5 eksemplar: unit_price = 80 * (500 + 1000) + 12000 = 132000; subtotal = 132000 * 5 + 25000 = 685000
    $this->actingAs($customer)->post(route('customer.cart.add'), [
        'produk_id' => $buku->id,
        'quantity' => 5,
        'page_count' => 80,
        'options' => $options,
    ])->assertRedirect();

    $hydrated = app(CustomerOrderService::class)->hydrateCart(session('customer_cart', []));
    expect($hydrated['items'])->toHaveCount(1)
        ->and($hydrated['items'][0]['measure'])->toBe(80.0)
        ->and($hydrated['items'][0]['unit_price'])->toBe(132000)
        ->and($hydrated['items'][0]['subtotal'])->toBe(685000)
        ->and($hydrated['items'][0]['spec_summary'])->toBe('80 halaman');
});

test('min_order_qty, qty_step, automatic price_tiers, anti-tampering, and 32-bit overflow guard work across cart and checkout', function () {
    Storage::fake('cloudinary');
    Mail::fake();

    $customer = User::factory()->customer()->create(['phone' => '081234567890']);
    $kat = Kategori::firstOrCreate(['nama_kategori' => 'Digital Printing']);

    $pin = Produk::create([
        'nama_produk' => 'Pin Custom Peniti',
        'kategori_id' => $kat->id,
        'type' => 'service',
        'harga' => 3500,
        'pricing_mode' => 'unit',
        'unit_label' => 'pcs',
        'min_order_qty' => 10,
        'qty_step' => 5,
        'price_tiers' => [
            ['min_qty' => 50, 'unit_price' => 3000],
            ['min_qty' => 100, 'unit_price' => 2500],
        ],
        'stock' => 0,
        'is_active' => true,
        'needs_design' => false,
    ]);

    // 1. Reject qty < min_order_qty or not matching qty_step on add
    foreach ([5, 9, 11, 14, 23] as $badQty) {
        $this->actingAs($customer)->post(route('customer.cart.add'), [
            'produk_id' => $pin->id,
            'quantity' => $badQty,
        ])->assertSessionHasErrors('quantity');
    }

    // 2. Add valid min qty 10 with forged price fields -> forged fields ignored
    $this->actingAs($customer)->post(route('customer.cart.add'), [
        'produk_id' => $pin->id,
        'quantity' => 10,
        'unit_price' => 1,
        'base_rate' => 1,
        'subtotal' => 1,
    ])->assertRedirect();

    $cartKey = array_key_first(session('customer_cart', []));
    $service = app(CustomerOrderService::class);
    expect($service->hydrateCart(session('customer_cart', []))['items'][0]['unit_price'])->toBe(3500);

    // 3. Reject invalid qty_step on update & editItem
    $this->actingAs($customer)->patch(route('customer.cart.update', $cartKey), ['quantity' => 12])
        ->assertSessionHasErrors('quantity');
    $this->actingAs($customer)->put(route('customer.cart.edit', $cartKey), ['quantity' => 9])
        ->assertSessionHasErrors('quantity');

    // 4. Update qty to 50 -> tier automatically switches to 3000
    $this->actingAs($customer)->patch(route('customer.cart.update', $cartKey), ['quantity' => 50])
        ->assertRedirect(route('customer.cart.index'));
    $tier50 = $service->hydrateCart(session('customer_cart', []));
    expect($tier50['items'][0]['unit_price'])->toBe(3000)
        ->and($tier50['items'][0]['subtotal'])->toBe(150000);

    // 5. EditItem qty to 100 -> tier automatically switches to 2500 and persists to Order
    $this->actingAs($customer)->put(route('customer.cart.edit', $cartKey), ['quantity' => 100])
        ->assertRedirect(route('customer.cart.index'));

    $this->actingAs($customer)->post(route('customer.checkout.store'), [
        'customer_name' => $customer->name,
        'customer_phone' => $customer->phone,
        'delivery_method' => 'pickup',
        'payment_method' => 'transfer',
        'unit_price' => 1,
        'total' => 1,
        'claimed_amount' => 1,
        'proof_image' => makePrintingProofPng('tier-proof.png'),
    ])->assertRedirect();

    $order = Order::with('items')->latest('id')->firstOrFail();
    expect($order->total)->toBe(250000)
        ->and($order->items->first()->unit_price)->toBe(2500)
        ->and($order->items->first()->subtotal)->toBe(250000);

    // 6. 32-bit overflow (> 2.000.000.000): add() allows cart insertion, createFromCart() rejects cleanly with 302 errors('cart')
    $expensiveBanner = Produk::create([
        'nama_produk' => 'Spanduk Raksasa Overflow',
        'kategori_id' => $kat->id,
        'type' => 'service',
        'harga' => 10000000,
        'pricing_mode' => 'area_m2',
        'unit_label' => 'm2',
        'stock' => 0,
        'is_active' => true,
        'needs_design' => false,
    ]);

    // 2000 x 1500 cm = 300 m2 -> unit_price = 3.000.000.000 > 2.000.000.000
    $this->actingAs($customer)->post(route('customer.cart.add'), [
        'produk_id' => $expensiveBanner->id,
        'quantity' => 1,
        'dimension_unit' => 'cm',
        'width_cm' => 2000,
        'height_cm' => 1500,
    ])->assertRedirect();

    $this->actingAs($customer)->post(route('customer.checkout.store'), [
        'customer_name' => $customer->name,
        'customer_phone' => $customer->phone,
        'delivery_method' => 'pickup',
        'payment_method' => 'transfer',
        'proof_image' => makePrintingProofPng('overflow-area.png'),
    ])->assertStatus(302)->assertSessionHasErrors('cart');
});

test('multi-size cart rows stay separate, editItem auto-merges or skips step mismatch, and snapshots propagate to views, emails, and telegram', function () {
    Storage::fake('cloudinary');
    Mail::fake();

    $admin = User::factory()->create(['role' => 'admin', 'email' => 'owner@oscarmultimedia.id']);
    $customer = User::factory()->customer()->create([
        'name' => 'Budi Snapshot',
        'email' => 'budi@example.com',
        'phone' => '081234567890',
    ]);
    Profile::updateOrCreate(['id' => 1], ['judul' => 'Oscar Multimedia', 'konten' => 'Profil']);
    Kontak::updateOrCreate(['id' => 1], ['alamat' => 'Jl. Pemuda 88', 'email' => 'owner@oscarmultimedia.id']);

    $kat = Kategori::firstOrCreate(['nama_kategori' => 'Digital Printing']);

    $spanduk = Produk::create([
        'nama_produk' => 'Spanduk Multi Ukuran',
        'kategori_id' => $kat->id,
        'type' => 'service',
        'harga' => 25000,
        'pricing_mode' => 'area_m2',
        'unit_label' => 'm2',
        'min_area_m2' => 1.00,
        'stock' => 0,
        'is_active' => true,
        'needs_design' => true,
    ]);
    $desainOptGroup = $spanduk->optionGroups()->create([
        'name' => 'Jasa Desain',
        'is_required' => false,
        'price_basis' => 'per_order',
        'sort_order' => 0,
    ]);
    $desainOpt = $desainOptGroup->values()->create(['label' => 'Tambah Desain Layout', 'price_delta' => 25000, 'sort_order' => 0]);

    $stiker = Produk::create([
        'nama_produk' => 'Stiker Snapshot A3+',
        'kategori_id' => $kat->id,
        'type' => 'service',
        'harga' => 15000,
        'pricing_mode' => 'sheet_fit',
        'unit_label' => 'lembar A3+',
        'stock' => 0,
        'is_active' => true,
        'needs_design' => false,
    ]);

    $buku = Produk::create([
        'nama_produk' => 'Buku Snapshot Halaman',
        'kategori_id' => $kat->id,
        'type' => 'service',
        'harga' => 500,
        'pricing_mode' => 'pages',
        'unit_label' => 'buku',
        'stock' => 0,
        'is_active' => true,
        'needs_design' => false,
    ]);

    // 1. Two banners with different sizes stay as 2 separate cart rows
    $this->actingAs($customer)->post(route('customer.cart.add'), [
        'produk_id' => $spanduk->id,
        'quantity' => 1,
        'width_cm' => 200,
        'height_cm' => 100,
        'options' => [$desainOptGroup->id => $desainOpt->id],
    ])->assertRedirect();

    $this->actingAs($customer)->post(route('customer.cart.add'), [
        'produk_id' => $spanduk->id,
        'quantity' => 1,
        'width_cm' => 300,
        'height_cm' => 150,
        'options' => [$desainOptGroup->id => $desainOpt->id],
    ])->assertRedirect();

    $cart = session('customer_cart', []);
    expect($cart)->toHaveCount(2);
    $keys = array_keys($cart);

    // 2. Edit row 2 to match row 1 (200 x 100 cm) -> auto-merges into 1 row with qty 2
    $this->actingAs($customer)->put(route('customer.cart.edit', $keys[1]), [
        'quantity' => 1,
        'width_cm' => 200,
        'height_cm' => 100,
        'options' => [$desainOptGroup->id => $desainOpt->id],
    ])->assertRedirect(route('customer.cart.index'));

    $mergedCart = session('customer_cart', []);
    expect($mergedCart)->toHaveCount(1)
        ->and($mergedCart[$keys[0]]['quantity'])->toBe(2);

    // 3. Step mismatch skips merge; > 10000 combined qty rejects with quantity error
    $stepProd = Produk::create([
        'nama_produk' => 'Kartu Step Test',
        'kategori_id' => $kat->id,
        'type' => 'service',
        'harga' => 1000,
        'pricing_mode' => 'unit',
        'unit_label' => 'pack',
        'min_order_qty' => 10,
        'qty_step' => 4,
        'stock' => 0,
        'is_active' => true,
        'needs_design' => false,
    ]);
    $this->actingAs($customer)->post(route('customer.cart.add'), [
        'produk_id' => $stepProd->id,
        'quantity' => 10,
        'notes' => 'Batch 1',
    ])->assertRedirect();
    $this->actingAs($customer)->post(route('customer.cart.add'), [
        'produk_id' => $stepProd->id,
        'quantity' => 10,
        'notes' => 'Batch 2',
    ])->assertRedirect();

    $stepKeys = collect(session('customer_cart', []))->where('produk_id', $stepProd->id)->keys()->values();
    expect($stepKeys)->toHaveCount(2);

    // Combined 10 + 10 = 20 -> (20 - 10) % 4 = 2 != 0 -> skips merge, remains 2 rows
    $this->actingAs($customer)->put(route('customer.cart.edit', $stepKeys[1]), [
        'quantity' => 10,
        'notes' => 'Batch 1',
    ])->assertRedirect(route('customer.cart.index'));
    expect(collect(session('customer_cart', []))->where('produk_id', $stepProd->id))->toHaveCount(2);

    // Combined > 10000 -> rejected
    $highProd = Produk::create([
        'nama_produk' => 'Brosur Max Merge',
        'kategori_id' => $kat->id,
        'type' => 'service',
        'harga' => 500,
        'stock' => 0,
        'is_active' => true,
        'needs_design' => false,
    ]);
    $this->actingAs($customer)->post(route('customer.cart.add'), ['produk_id' => $highProd->id, 'quantity' => 6000, 'notes' => 'A']);
    $this->actingAs($customer)->post(route('customer.cart.add'), ['produk_id' => $highProd->id, 'quantity' => 5000, 'notes' => 'B']);
    $highKeyB = collect(session('customer_cart', []))->where('produk_id', $highProd->id)->last()['key'];
    $this->actingAs($customer)->put(route('customer.cart.edit', $highKeyB), ['quantity' => 5000, 'notes' => 'A'])
        ->assertSessionHasErrors('quantity');

    // 4. Clean cart with area_m2 + sheet_fit + pages, then checkout and verify full snapshot propagation
    session()->forget('customer_cart');
    $this->actingAs($customer)->post(route('customer.cart.add'), [
        'produk_id' => $spanduk->id,
        'quantity' => 1,
        'width_cm' => 200,
        'height_cm' => 100,
        'options' => [$desainOptGroup->id => $desainOpt->id],
    ])->assertRedirect();
    $this->actingAs($customer)->post(route('customer.cart.add'), [
        'produk_id' => $stiker->id,
        'quantity' => 100,
        'width_cm' => 5,
        'height_cm' => 5,
    ])->assertRedirect();
    $this->actingAs($customer)->post(route('customer.cart.add'), [
        'produk_id' => $buku->id,
        'quantity' => 2,
        'page_count' => 80,
    ])->assertRedirect();

    $this->actingAs($customer)->get(route('customer.cart.index'))
        ->assertOk()
        ->assertSee('200 x 100 cm (2,00 m2)')
        ->assertSee('5 x 5 cm (40 pcs/lembar, 100 pcs = 3 lembar A3+)')
        ->assertSee('80 halaman')
        ->assertSee('sekali bayar');

    $this->actingAs($customer)->get(route('customer.checkout'))
        ->assertOk()
        ->assertSee('200 x 100 cm (2,00 m2)')
        ->assertSee('3 lembar A3+')
        ->assertSee('80 halaman');

    config([
        'services.telegram.bot_token' => '123456:TEST',
        'services.telegram.chat_id' => '-100123456',
    ]);
    Http::fake([
        'https://api.telegram.org/*' => Http::response(['ok' => true], 200),
    ]);

    $this->actingAs($customer)->post(route('customer.checkout.store'), [
        'customer_name' => $customer->name,
        'customer_phone' => $customer->phone,
        'delivery_method' => 'pickup',
        'payment_method' => 'qris',
        'confirm_design' => '1',
        'proof_image' => makePrintingProofPng('snapshot-checkout.png'),
    ])->assertRedirect();

    $order = Order::with('items')->latest('id')->firstOrFail();

    $expectedTokens = [
        '200 x 100 cm (2,00 m2)',
        '5 x 5 cm (40 pcs/lembar, 100 pcs = 3 lembar A3+)',
        '80 halaman',
        '(+Rp 25.000 sekali bayar)',
    ];

    // Customer Order Show, Admin Order Show, Admin Receipt
    foreach ([
        [$customer, route('customer.orders.show', $order)],
        [$admin, route('admin.orders.show', $order)],
        [$admin, route('admin.orders.receipt', $order)],
    ] as [$actor, $url]) {
        $resp = $this->actingAs($actor)->get($url)->assertOk();
        foreach ($expectedTokens as $token) {
            $resp->assertSee($token);
        }
    }

    // Emails & Telegram
    $customerMailHtml = (new OrderInvoiceMail($order, 'created'))->render();
    $adminMailHtml = (new AdminOrderNotificationMail($order, 'new_order'))->render();
    $telegramMsg = AdminTelegramNotifier::buildMessage($order, 'new_order');

    foreach ($expectedTokens as $token) {
        expect($customerMailHtml)->toContain($token)
            ->and($adminMailHtml)->toContain($token)
            ->and($telegramMsg)->toContain($token);
    }

    Http::assertSent(fn ($req) => str_contains((string) $req['text'], '40 pcs/lembar, 100 pcs = 3 lembar A3+')
        && str_contains((string) $req['text'], 'sekali bayar'));
});

test('admin ProdukController and ProdukOptionController validate and persist printing pricing fields, partial PUT, and price_basis', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $kat = Kategori::firstOrCreate(['nama_kategori' => 'Digital Printing']);

    // 1. Store product with printing fields & unsorted price_tiers + blank row
    $this->actingAs($admin)->post(route('admin.produk.store'), [
        'nama_produk' => 'Sticker Die Cut Custom',
        'kategori_id' => $kat->id,
        'type' => 'service',
        'harga' => 18000,
        'pricing_mode' => 'sheet_fit',
        'unit_label' => 'lembar A3+',
        'min_order_qty' => 20,
        'qty_step' => 10,
        'min_area_m2' => 1.5,
        'price_tiers' => [
            ['min_qty' => 50, 'unit_price' => 12000],
            ['min_qty' => '', 'unit_price' => ''],
            ['min_qty' => 10, 'unit_price' => 15000],
        ],
    ])->assertRedirect(route('admin.produk.index'));

    $produk = Produk::where('nama_produk', 'Sticker Die Cut Custom')->firstOrFail();
    expect($produk->pricing_mode)->toBe('sheet_fit')
        ->and($produk->unit_label)->toBe('lembar A3+')
        ->and($produk->min_order_qty)->toBe(20)
        ->and($produk->qty_step)->toBe(10)
        ->and($produk->min_area_m2)->toBe(1.5)
        ->and($produk->price_tiers)->toBe([
            ['min_qty' => 10, 'unit_price' => 15000],
            ['min_qty' => 50, 'unit_price' => 12000],
        ]);

    // 2. Reject invalid tiers (duplicate min_qty, negative price, overflow) and invalid bounds
    $this->actingAs($admin)->post(route('admin.produk.store'), [
        'nama_produk' => 'Invalid Tiers',
        'kategori_id' => $kat->id,
        'type' => 'service',
        'harga' => 10000,
        'pricing_mode' => 'invalid_mode',
        'min_order_qty' => 0,
        'qty_step' => -1,
        'min_area_m2' => 0,
        'price_tiers' => [
            ['min_qty' => 10, 'unit_price' => -500],
            ['min_qty' => 10, 'unit_price' => 2000000000],
        ],
    ])->assertStatus(302)->assertSessionHasErrors([
        'pricing_mode',
        'min_order_qty',
        'qty_step',
        'min_area_m2',
        'price_tiers.1.min_qty',
        'price_tiers.0.unit_price',
        'price_tiers.1.unit_price',
    ]);

    // 3. Partial PUT without printing fields preserves existing printing fields & tiers
    $this->actingAs($admin)->put(route('admin.produk.update', $produk), [
        'nama_produk' => 'Sticker Die Cut Updated',
        'kategori_id' => $kat->id,
        'type' => 'service',
        'harga' => 19000,
    ])->assertRedirect(route('admin.produk.index'));

    $produk->refresh();
    expect($produk->nama_produk)->toBe('Sticker Die Cut Updated')
        ->and($produk->harga)->toBe(19000)
        ->and($produk->pricing_mode)->toBe('sheet_fit')
        ->and($produk->unit_label)->toBe('lembar A3+')
        ->and($produk->min_order_qty)->toBe(20)
        ->and($produk->qty_step)->toBe(10)
        ->and($produk->price_tiers)->toHaveCount(2);

    // 4. PUT with _has_price_tiers=1 and empty tiers clears price_tiers to null
    $this->actingAs($admin)->put(route('admin.produk.update', $produk), [
        'nama_produk' => 'Sticker Die Cut Updated',
        'kategori_id' => $kat->id,
        'type' => 'service',
        'harga' => 19000,
        '_has_price_tiers' => '1',
        'price_tiers' => [
            ['min_qty' => '', 'unit_price' => ''],
        ],
    ])->assertRedirect(route('admin.produk.index'));

    expect($produk->fresh()->price_tiers)->toBeNull();

    // 5. ProdukOptionController saves price_basis & rejects invalid price_basis
    $this->actingAs($admin)->put(route('admin.produk.options.update', $produk), [
        'needs_design' => '1',
        'groups' => [
            [
                'name' => 'Bahan',
                'is_required' => '1',
                'price_basis' => 'per_measure',
                'values' => [['label' => 'Vinyl', 'price_delta' => 5000]],
            ],
            [
                'name' => 'Desain',
                'is_required' => '0',
                'price_basis' => 'per_order',
                'values' => [['label' => 'Desain Custom', 'price_delta' => 25000]],
            ],
        ],
    ])->assertRedirect(route('admin.produk.options.edit', $produk));

    $produk->refresh()->load('optionGroups');
    expect($produk->optionGroups[0]->price_basis)->toBe('per_measure')
        ->and($produk->optionGroups[1]->price_basis)->toBe('per_order');

    $this->actingAs($admin)->put(route('admin.produk.options.update', $produk), [
        'needs_design' => '1',
        'groups' => [
            [
                'name' => 'Bahan',
                'is_required' => '1',
                'price_basis' => 'per_invalid',
                'values' => [['label' => 'Vinyl', 'price_delta' => 5000]],
            ],
        ],
    ])->assertSessionHasErrors('groups.0.price_basis');
});

test('admin product and option UI invariants hold and DemoProductOptionsSeeder runs idempotently without wiping Profile, Kontak, or Order', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $kat = Kategori::firstOrCreate(['nama_kategori' => 'Digital Printing']);

    $profile = Profile::updateOrCreate(['id' => 1], [
        'judul' => 'Profil Toko Persisten',
        'konten' => 'Jangan ditimpa seeder',
    ]);
    $kontak = Kontak::updateOrCreate(['id' => 1], [
        'alamat' => 'Jl. Persisten No. 99',
        'email' => 'persisten@example.com',
    ]);
    $existingOrder = Order::create([
        'order_number' => 'ORD-KEEP-001',
        'channel' => 'walk_in',
        'customer_name' => 'Pelanggan Tetap',
        'delivery_method' => 'pickup',
        'status' => 'new',
        'payment_status' => 'unpaid',
        'subtotal' => 50000,
        'total' => 50000,
        'paid_amount' => 0,
    ]);

    // Pre-existing spanduk with custom foto should keep its foto after seeder
    Produk::create([
        'nama_produk' => 'Cetak Spanduk Flexi 280gr',
        'kategori_id' => $kat->id,
        'type' => 'service',
        'harga' => 20000,
        'foto' => 'produk/custom-spanduk.jpg',
        'is_active' => true,
    ]);

    $this->seed(DemoProductOptionsSeeder::class);
    $this->seed(DemoProductOptionsSeeder::class);

    expect(Profile::find($profile->id)->judul)->toBe('Profil Toko Persisten')
        ->and(Kontak::find($kontak->id)->alamat)->toBe('Jl. Persisten No. 99')
        ->and(Order::where('order_number', 'ORD-KEEP-001')->exists())->toBeTrue();

    $spanduk = Produk::where('nama_produk', 'Cetak Spanduk Flexi 280gr')->with('optionGroups')->firstOrFail();
    $pin = Produk::where('nama_produk', 'Pin Custom Peniti')->firstOrFail();
    $stiker = Produk::where('nama_produk', 'Cetak Stiker A3+')->with('optionGroups')->firstOrFail();
    $buku = Produk::where('nama_produk', 'Cetak Dokumen & Buku')->with('optionGroups')->firstOrFail();

    expect($spanduk->foto)->toBe('produk/custom-spanduk.jpg')
        ->and($spanduk->pricing_mode)->toBe('area_m2')
        ->and($spanduk->optionGroups)->toHaveCount(3)
        ->and($pin->min_order_qty)->toBe(10)
        ->and($pin->qty_step)->toBe(5)
        ->and($pin->price_tiers)->toHaveCount(2)
        ->and($stiker->pricing_mode)->toBe('sheet_fit')
        ->and($buku->pricing_mode)->toBe('pages');

    // UI invariants on /admin/produk, /admin/produk/{id}/options, and storefront detail
    foreach ([
        route('admin.produk.index'),
        route('admin.produk.options.edit', $spanduk),
        route('admin.produk.options.edit', $stiker),
        route('admin.produk.options.edit', $buku),
    ] as $url) {
        $resp = $this->actingAs($admin)->get($url)->assertOk();
        $html = $resp->getContent();
        $resp->assertDontSee('&amp;amp;', false)
            ->assertDontSee('return confirm(', false);

        if (preg_match_all('/<(button|a)\b[^>]*class="[^"]*\bbtn-admin-(?:primary|secondary|danger(?:-solid)?)\b[^"]*"[^>]*>(.*?)<\/\1>/is', $html, $btnMatches)) {
            foreach ($btnMatches[2] as $innerHtml) {
                expect($innerHtml)->toMatch('/<i\b[^>]*class="[^"]*\bbi-/i');
            }
        }
    }

    $this->get(route('detail', $spanduk))->assertOk()->assertSee('m2');
    $this->get(route('detail', $stiker))->assertOk()->assertSee('lembar A3+');
    $this->get(route('detail', $buku))->assertOk()->assertSee('buku');
    $this->get(route('detail', $pin))->assertOk()->assertSee('Harga Grosir');
    $this->get(route('produk'))->assertOk()->assertSee('/ m2');
});
