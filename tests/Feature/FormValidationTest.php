<?php

use App\Models\Kategori;
use App\Models\Kontak;
use App\Models\Order;
use App\Models\Popup;
use App\Models\Produk;
use App\Models\Profile;
use App\Models\StockOpname;
use App\Models\User;

test('produk rejects negative prices, negative stock, duplicate sku, and integer overflow with Indonesian messages', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $kat = Kategori::firstOrCreate(['nama_kategori' => 'Computer']);

    $existing = Produk::create([
        'nama_produk' => 'Mouse Wireless',
        'kategori_id' => $kat->id,
        'type' => 'product',
        'sku' => 'MSE-001',
        'harga' => 120000,
        'cost_price' => 80000,
        'stock' => 10,
        'min_stock' => 2,
        'is_active' => true,
    ]);

    // Negative numbers rejected
    $response = $this->actingAs($admin)->post(route('admin.produk.store'), [
        'nama_produk' => 'Keyboard Gaming',
        'kategori_id' => $kat->id,
        'type' => 'product',
        'harga' => -5000,
        'cost_price' => -1000,
        'stock' => -3,
        'min_stock' => -1,
    ]);

    $response->assertStatus(302)
        ->assertSessionHasErrors(['harga', 'cost_price', 'stock', 'min_stock']);

    expect(session('errors')->first('harga'))->toBe('Harga jual tidak boleh bernilai negatif.')
        ->and(session('errors')->first('cost_price'))->toBe('HPP / Modal tidak boleh bernilai negatif.')
        ->and(session('errors')->first('stock'))->toBe('Stok tidak boleh bernilai negatif.');

    // Integer overflow returns 302 validation error, never 500
    $overflowResponse = $this->actingAs($admin)->post(route('admin.produk.store'), [
        'nama_produk' => 'Server Rack',
        'kategori_id' => $kat->id,
        'type' => 'product',
        'harga' => 9999999999,
        'stock' => 99999999,
    ]);

    $overflowResponse->assertStatus(302)
        ->assertSessionHasErrors(['harga', 'stock']);

    // Duplicate SKU rejected
    $dupSkuResponse = $this->actingAs($admin)->post(route('admin.produk.store'), [
        'nama_produk' => 'Mouse Lain',
        'kategori_id' => $kat->id,
        'type' => 'product',
        'sku' => 'MSE-001',
        'harga' => 50000,
    ]);

    $dupSkuResponse->assertStatus(302)->assertSessionHasErrors('sku');
    expect(session('errors')->first('sku'))->toBe('SKU sudah digunakan oleh item lain.');

    // Blank SKU normalizes to null on two items without violating unique constraint, and service with null harga defaults cleanly
    $this->actingAs($admin)->post(route('admin.produk.store'), [
        'nama_produk' => 'Jasa Desain Custom',
        'kategori_id' => $kat->id,
        'type' => 'service',
        'sku' => '   ',
        'harga' => null,
    ])->assertRedirect(route('admin.produk.index'));

    $this->actingAs($admin)->post(route('admin.produk.store'), [
        'nama_produk' => 'Jasa Cetak Custom',
        'kategori_id' => $kat->id,
        'type' => 'service',
        'sku' => '',
        'harga' => 0,
    ])->assertRedirect(route('admin.produk.index'));

    // Update also guards negative values
    $this->actingAs($admin)->put(route('admin.produk.update', $existing->id), [
        'nama_produk' => $existing->nama_produk,
        'kategori_id' => $kat->id,
        'type' => 'product',
        'harga' => -1,
    ])->assertStatus(302)->assertSessionHasErrors('harga');
});

test('kategori rejects blank and duplicate names with Indonesian messages', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    Kategori::firstOrCreate(['nama_kategori' => 'Digital Printing']);

    $blankRes = $this->actingAs($admin)->post(route('admin.kategori.store'), [
        'nama_kategori' => '   ',
    ]);
    $blankRes->assertStatus(302)->assertSessionHasErrors('nama_kategori');
    expect(session('errors')->first('nama_kategori'))->toBe('Nama kategori wajib diisi.');

    $dupRes = $this->actingAs($admin)->post(route('admin.kategori.store'), [
        'nama_kategori' => 'Digital Printing',
    ]);
    $dupRes->assertStatus(302)->assertSessionHasErrors('nama_kategori');
    expect(session('errors')->first('nama_kategori'))->toBe('Nama kategori sudah terdaftar.');
});

test('order store validates numeric phone, non-negative money, shipping address, cart items, and overflow', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $kat = Kategori::firstOrCreate(['nama_kategori' => 'Digital Printing']);
    $produk = Produk::create([
        'nama_produk' => 'Spanduk Flexi',
        'kategori_id' => $kat->id,
        'type' => 'service',
        'harga' => 50000,
        'stock' => 0,
        'is_active' => true,
    ]);

    // Invalid phone letters, short phone, negative money, empty shipping address for delivery
    $invalidPhoneAndMoney = $this->actingAs($admin)->post(route('admin.orders.store'), [
        'channel' => 'walk_in',
        'customer_name' => 'Budi',
        'customer_phone' => 'abcde',
        'delivery_method' => 'delivery',
        'shipping_address' => '   ',
        'discount' => -5000,
        'shipping_cost' => -2000,
        'initial_payment_amount' => -1000,
        'items' => [
            ['produk_id' => $produk->id, 'quantity' => 1, 'unit_price' => -100],
        ],
    ]);

    $invalidPhoneAndMoney->assertStatus(302)
        ->assertSessionHasErrors([
            'customer_phone',
            'shipping_address',
            'discount',
            'shipping_cost',
            'initial_payment_amount',
            'items.0.unit_price',
        ]);

    expect(session('errors')->first('customer_phone'))->toBe('No. WhatsApp / HP harus berupa angka saja (8–15 digit).')
        ->and(session('errors')->first('shipping_address'))->toBe('Alamat pengiriman wajib diisi jika metode pengambilan Diantar.')
        ->and(session('errors')->first('discount'))->toBe('Diskon tidak boleh bernilai negatif.')
        ->and(session('errors')->first('shipping_cost'))->toBe('Ongkos kirim tidak boleh bernilai negatif.')
        ->and(session('errors')->first('initial_payment_amount'))->toBe('Nominal pembayaran awal tidak boleh bernilai negatif.')
        ->and(session('errors')->first('items.0.unit_price'))->toBe('Harga satuan item tidak boleh bernilai negatif.');

    // Short phone digits rejected
    $this->actingAs($admin)->post(route('admin.orders.store'), [
        'channel' => 'walk_in',
        'customer_name' => 'Budi',
        'customer_phone' => '123',
        'delivery_method' => 'pickup',
        'items' => [
            ['produk_id' => $produk->id, 'quantity' => 1],
        ],
    ])->assertStatus(302)->assertSessionHasErrors('customer_phone');

    // Overflow money returns 302 validation error, not 500
    $this->actingAs($admin)->post(route('admin.orders.store'), [
        'channel' => 'walk_in',
        'customer_name' => 'Budi',
        'delivery_method' => 'pickup',
        'discount' => 9999999999,
        'items' => [
            ['produk_id' => $produk->id, 'quantity' => 1, 'unit_price' => 9999999999],
        ],
    ])->assertStatus(302)->assertSessionHasErrors(['discount', 'items.0.unit_price']);

    // Empty cart rejected
    $emptyCart = $this->actingAs($admin)->post(route('admin.orders.store'), [
        'channel' => 'walk_in',
        'customer_name' => 'Budi',
        'delivery_method' => 'pickup',
        'items' => [],
    ]);
    $emptyCart->assertStatus(302)->assertSessionHasErrors('items');
    expect(session('errors')->first('items'))->toBe('Tambahkan minimal 1 item pesanan.');

    // Valid numeric phone accepted
    $validRes = $this->actingAs($admin)->post(route('admin.orders.store'), [
        'channel' => 'walk_in',
        'customer_name' => 'Budi Santoso',
        'customer_phone' => '081234567890',
        'delivery_method' => 'pickup',
        'items' => [
            ['produk_id' => $produk->id, 'quantity' => 2],
        ],
    ]);
    $validRes->assertRedirect();

    $order = Order::latest('id')->firstOrFail();
    expect($order->customer_phone)->toBe('081234567890');

    // Payment & cancel validation on created order
    $this->actingAs($admin)->post(route('admin.orders.payments.store', $order), [
        'amount' => 0,
        'method' => 'cash',
    ])->assertStatus(302)->assertSessionHasErrors('amount');
    expect(session('errors')->first('amount'))->toBe('Nominal pembayaran minimal Rp 1.');

    $this->actingAs($admin)->post(route('admin.orders.cancel', $order), [
        'reason' => 'ab',
    ])->assertStatus(302)->assertSessionHasErrors('reason');
    expect(session('errors')->first('reason'))->toBe('Alasan pembatalan minimal 3 karakter.');
});

test('inventory restock and stock opname validate negative counts, partial scope category, and overflow', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $kat = Kategori::firstOrCreate(['nama_kategori' => 'Computer']);
    $product = Produk::create([
        'nama_produk' => 'Kabel HDMI',
        'kategori_id' => $kat->id,
        'type' => 'product',
        'sku' => 'HDM-01',
        'harga' => 45000,
        'cost_price' => 25000,
        'stock' => 10,
        'min_stock' => 2,
        'is_active' => true,
    ]);

    // Restock validation
    $this->actingAs($admin)->post(route('admin.stock-movements.restock'), [
        'produk_id' => $product->id,
        'quantity' => 0,
        'unit_cost' => -100,
    ])->assertStatus(302)->assertSessionHasErrors(['quantity', 'unit_cost']);

    expect(session('errors')->first('quantity'))->toBe('Jumlah masuk minimal 1.')
        ->and(session('errors')->first('unit_cost'))->toBe('HPP baru tidak boleh bernilai negatif.');

    $this->actingAs($admin)->post(route('admin.stock-movements.restock'), [
        'produk_id' => $product->id,
        'quantity' => 5,
        'unit_cost' => 9999999999,
    ])->assertStatus(302)->assertSessionHasErrors('unit_cost');

    // Partial opname without category rejected
    $this->actingAs($admin)->post(route('admin.stock-opnames.store'), [
        'opname_date' => now()->toDateString(),
        'scope' => 'partial',
        'kategori_id' => null,
    ])->assertStatus(302)->assertSessionHasErrors('kategori_id');

    expect(session('errors')->first('kategori_id'))
        ->toBe('Pilih kategori terlebih dahulu untuk cakupan Stock Opname parsial.');

    // Create full draft opname then test negative physical_stock & overflow
    $this->actingAs($admin)->post(route('admin.stock-opnames.store'), [
        'opname_date' => now()->toDateString(),
        'scope' => 'full',
    ])->assertRedirect();

    $opname = StockOpname::latest('id')->firstOrFail();
    $item = $opname->items()->firstOrFail();

    $this->actingAs($admin)->put(route('admin.stock-opnames.update', $opname), [
        'items' => [
            $item->id => ['physical_stock' => -2],
        ],
    ])->assertStatus(302)->assertSessionHasErrors("items.{$item->id}.physical_stock");

    expect(session('errors')->first("items.{$item->id}.physical_stock"))
        ->toBe('Stok fisik tidak boleh bernilai negatif.');

    $this->actingAs($admin)->put(route('admin.stock-opnames.update', $opname), [
        'items' => [
            $item->id => ['physical_stock' => 99999999],
        ],
    ])->assertStatus(302)->assertSessionHasErrors("items.{$item->id}.physical_stock");
});

test('kontak inline errors render correctly and order create renders client validation guards', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $res = $this->actingAs($admin)
        ->from(route('admin.kontak.index'))
        ->followingRedirects()
        ->post(route('admin.kontak.save'), [
            'alamat' => '   ',
            'email' => 'bukan-email',
            'maps_link' => 'bukan-url',
        ]);

    $res->assertOk()
        ->assertSee('is-invalid')
        ->assertSee('Alamat toko wajib diisi.')
        ->assertSee('Format alamat email tidak valid.')
        ->assertSee('Link Google Maps harus berupa URL valid (diawali https://).');

    $this->actingAs($admin)
        ->get(route('admin.orders.create'))
        ->assertOk()
        ->assertSee('data-digits-only', false)
        ->assertSee('posClientErrorBox', false);
});

test('admin can edit order customer info including phone recovery, validates inputs, blocks cancelled orders, and renders copy receipt action', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $kat = Kategori::firstOrCreate(['nama_kategori' => 'Digital Printing']);
    $produk = Produk::create([
        'nama_produk' => 'Cetak Stiker A3',
        'kategori_id' => $kat->id,
        'type' => 'service',
        'harga' => 20000,
        'stock' => 0,
        'is_active' => true,
    ]);

    // Buat order awal tanpa nomor WA (human error scenario)
    $this->actingAs($admin)->post(route('admin.orders.store'), [
        'channel' => 'walk_in',
        'customer_name' => 'Rina',
        'customer_phone' => null,
        'delivery_method' => 'delivery',
        'shipping_address' => 'Jl. Merpati No. 1',
        'items' => [
            ['produk_id' => $produk->id, 'quantity' => 2],
        ],
    ])->assertRedirect();

    $order = Order::latest('id')->firstOrFail();

    // Show page renders edit modal + copy WA nota button even without customer_phone
    $this->actingAs($admin)
        ->get(route('admin.orders.show', $order))
        ->assertOk()
        ->assertSee('id="editCustomerModal"', false)
        ->assertSee('id="copyWaNotaBtn"', false)
        ->assertSee('id="waNotaPayload"', false);

    // Invalid phone letters & missing address for delivery rejected
    $this->actingAs($admin)->patch(route('admin.orders.customer.update', $order), [
        'customer_name' => 'Rina Permata',
        'customer_phone' => '08abc123',
        'shipping_address' => '   ',
    ])->assertStatus(302)->assertSessionHasErrors(['customer_phone', 'shipping_address']);

    expect(session('errors')->first('customer_phone'))->toBe('No. WhatsApp / HP harus berupa angka saja (8–15 digit).')
        ->and(session('errors')->first('shipping_address'))->toBe('Alamat pengiriman wajib diisi jika metode pengambilan Diantar.');

    // Valid edit succeeds and updates WA summary URL
    $this->actingAs($admin)->patch(route('admin.orders.customer.update', $order), [
        'customer_name' => 'Rina Permata',
        'customer_phone' => '081298765432',
        'shipping_address' => 'Jl. Elang No. 8',
        'notes' => 'Tolong kabari sebelum kurir berangkat',
    ])->assertRedirect(route('admin.orders.show', $order));

    $order->refresh();
    expect($order->customer_name)->toBe('Rina Permata')
        ->and($order->customer_phone)->toBe('081298765432')
        ->and($order->shipping_address)->toBe('Jl. Elang No. 8')
        ->and($order->notes)->toBe('Tolong kabari sebelum kurir berangkat')
        ->and($order->whatsappSummaryUrl())->toContain('https://wa.me/6281298765432')
        ->and($order->whatsappSummaryText())->toContain($order->order_number);

    // Cancelled order rejects customer edits and hides edit modal
    $this->actingAs($admin)->post(route('admin.orders.cancel', $order), [
        'reason' => 'Batal pesan',
    ])->assertRedirect();

    $this->actingAs($admin)->patch(route('admin.orders.customer.update', $order), [
        'customer_name' => 'Rina Baru',
        'customer_phone' => '081234567890',
        'shipping_address' => 'Jl. Elang No. 8',
    ])->assertStatus(302)->assertSessionHasErrors('customer');

    $this->actingAs($admin)
        ->get(route('admin.orders.show', $order))
        ->assertOk()
        ->assertDontSee('id="editCustomerModal"', false);
});

test('order status dropdown allows reversible transitions while keeping completed payment gate and cancelled lock', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $kat = Kategori::firstOrCreate(['nama_kategori' => 'Digital Printing']);
    $produk = Produk::create([
        'nama_produk' => 'Cetak Kartu Nama',
        'kategori_id' => $kat->id,
        'type' => 'service',
        'harga' => 45000,
        'stock' => 0,
        'is_active' => true,
    ]);

    $this->actingAs($admin)->post(route('admin.orders.store'), [
        'channel' => 'walk_in',
        'customer_name' => 'Fino',
        'delivery_method' => 'pickup',
        'initial_payment_amount' => 45000,
        'initial_payment_method' => 'qris',
        'items' => [
            ['produk_id' => $produk->id, 'quantity' => 1],
        ],
    ])->assertRedirect();

    $order = Order::latest('id')->firstOrFail();

    // Variant 2A unified layout & auto-save status dropdown UI markers
    $this->actingAs($admin)
        ->get(route('admin.orders.show', $order))
        ->assertOk()
        ->assertSee('id="orderStatusSelect"', false)
        ->assertSee('id="orderStatusForm"', false)
        ->assertSee('admin-order-meta-strip', false)
        ->assertSee('id="cancelOrderModal"', false)
        ->assertDontSee('Simpan Status');

    // Forward to ready, then completed, then revert backwards cleanly
    $this->actingAs($admin)->patch(route('admin.orders.status', $order), ['status' => 'ready'])->assertRedirect();
    expect($order->fresh()->status)->toBe('ready');

    $this->actingAs($admin)->patch(route('admin.orders.status', $order), ['status' => 'completed'])->assertRedirect();
    expect($order->fresh()->status)->toBe('completed')
        ->and($order->fresh()->completed_at)->not->toBeNull();

    // Revert completed -> in_progress -> new
    $this->actingAs($admin)->patch(route('admin.orders.status', $order), ['status' => 'in_progress'])->assertRedirect();
    expect($order->fresh()->status)->toBe('in_progress')
        ->and($order->fresh()->completed_at)->toBeNull();

    $this->actingAs($admin)->patch(route('admin.orders.status', $order), ['status' => 'new'])->assertRedirect();
    expect($order->fresh()->status)->toBe('new');

    // Cancel locks status transitions
    $this->actingAs($admin)->post(route('admin.orders.cancel', $order), [
        'reason' => 'Salah pesan',
    ])->assertRedirect();

    $this->actingAs($admin)->patch(route('admin.orders.status', $order), ['status' => 'ready'])
        ->assertStatus(302)
        ->assertSessionHasErrors('status');
});

test('redesigned order receipt renders invoice and thermal 80mm views with store contact and payment stamps', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $kat = Kategori::firstOrCreate(['nama_kategori' => 'Digital Printing']);
    $produk = Produk::create([
        'nama_produk' => 'Banner Outdoor 2x1m',
        'kategori_id' => $kat->id,
        'type' => 'service',
        'harga' => 100000,
        'stock' => 0,
        'is_active' => true,
    ]);

    Profile::updateOrCreate(['id' => 1], [
        'judul' => 'Oscar Multimedia - Mau Cetak Apa Saja Bisa',
        'konten' => 'Profil Oscar Multimedia',
    ]);

    Kontak::updateOrCreate(['id' => 1], [
        'alamat' => 'Jl. Merdeka No. 45 Solo',
        'email' => 'toko@oscar.test',
    ]);

    // Order dengan DP (BELUM LUNAS)
    $this->actingAs($admin)->post(route('admin.orders.store'), [
        'channel' => 'whatsapp',
        'customer_name' => 'Dina Marlina',
        'customer_phone' => '081234567890',
        'delivery_method' => 'delivery',
        'shipping_address' => 'Jl. Melati No. 3',
        'notes' => 'Kabari via WA kalau sudah selesai',
        'initial_payment_amount' => 40000,
        'initial_payment_method' => 'transfer',
        'items' => [
            ['produk_id' => $produk->id, 'quantity' => 1],
        ],
    ])->assertRedirect();

    $order = Order::latest('id')->firstOrFail();

    $this->actingAs($admin)
        ->get(route('admin.orders.receipt', $order))
        ->assertOk()
        ->assertSee('id="receiptInvoiceView"', false)
        ->assertSee('id="receiptThermalView"', false)
        ->assertSee('id="btnModeInvoice"', false)
        ->assertSee('id="btnModeThermal"', false)
        ->assertSee('brand-logo-img', false)
        ->assertSee('logo_oscar_old.png', false)
        ->assertSee('logo_oscar_old.ico', false)
        ->assertSee('Jl. Merdeka No. 45 Solo')
        ->assertSee('toko@oscar.test')
        ->assertSee('Oscar Multimedia')
        ->assertSee('Mau Cetak Apa Saja Bisa')
        ->assertSee('Layanan:')
        ->assertDontSee('Ambil di Toko')
        ->assertDontSee('Solusi Cetak')
        ->assertSee('BELUM LUNAS (DP)')
        ->assertSee('Dina Marlina')
        ->assertSee('Kabari via WA kalau sudah selesai');

    // Pelunasan mengubah stempel nota menjadi LUNAS
    $this->actingAs($admin)->post(route('admin.orders.payments.store', $order), [
        'amount' => 60000,
        'method' => 'cash',
    ])->assertRedirect();

    $this->actingAs($admin)
        ->get(route('admin.orders.receipt', $order))
        ->assertOk()
        ->assertSee('LUNAS');
});

test('excel exports produce valid xlsx archives with styled headers and row data across orders, stock movements, and opnames', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $kat = Kategori::firstOrCreate(['nama_kategori' => 'Computer']);
    $product = Produk::create([
        'nama_produk' => 'Kertas & Tinta Pack',
        'kategori_id' => $kat->id,
        'type' => 'product',
        'sku' => 'PCK-01',
        'harga' => 125000,
        'cost_price' => 90000,
        'stock' => 10,
        'min_stock' => 2,
        'is_active' => true,
    ]);

    $this->actingAs($admin)->post(route('admin.orders.store'), [
        'channel' => 'whatsapp',
        'customer_name' => 'Budi & Rekan',
        'customer_phone' => '081234567890',
        'delivery_method' => 'pickup',
        'items' => [
            ['produk_id' => $product->id, 'quantity' => 2],
        ],
    ])->assertRedirect();

    $order = Order::latest('id')->firstOrFail();

    $this->actingAs($admin)->post(route('admin.stock-opnames.store'), [
        'opname_date' => now()->toDateString(),
        'scope' => 'full',
    ])->assertRedirect();

    $opname = StockOpname::latest('id')->firstOrFail();

    $readSheetXml = function (string $binary): string {
        $tmp = tempnam(sys_get_temp_dir(), 'test_xlsx_');
        file_put_contents($tmp, $binary);
        $zip = new ZipArchive();
        expect($zip->open($tmp))->toBeTrue();
        expect($zip->locateName('[Content_Types].xml'))->not->toBeFalse();
        expect($zip->locateName('xl/styles.xml'))->not->toBeFalse();
        expect($zip->locateName('xl/workbook.xml'))->not->toBeFalse();
        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        @unlink($tmp);

        return (string) $sheetXml;
    };

    $orderExport = $this->actingAs($admin)->get(route('admin.orders.export'));
    $orderExport->assertOk();
    $orderSheet = $readSheetXml($orderExport->streamedContent());
    expect($orderSheet)
        ->toContain('No Order')
        ->toContain($order->order_number)
        ->toContain('Budi &amp; Rekan')
        ->toContain('081234567890')
        ->toContain('<v>250000</v>');

    $moveExport = $this->actingAs($admin)->get(route('admin.stock-movements.export'));
    $moveExport->assertOk();
    $moveSheet = $readSheetXml($moveExport->streamedContent());
    expect($moveSheet)
        ->toContain('Waktu')
        ->toContain('Kertas &amp; Tinta Pack')
        ->toContain('PCK-01');

    $opnameExport = $this->actingAs($admin)->get(route('admin.stock-opnames.export', $opname));
    $opnameExport->assertOk();
    $opnameSheet = $readSheetXml($opnameExport->streamedContent());
    expect($opnameSheet)
        ->toContain('Stok Sistem')
        ->toContain('Kertas &amp; Tinta Pack');
});

test('kategori and popup admin lists paginate cleanly at 10 items per page', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    foreach (range(1, 12) as $i) {
        Kategori::create(['nama_kategori' => sprintf('Kategori Uji %02d', $i)]);
        Popup::create([
            'image_path' => sprintf('popups/test-%02d.png', $i),
            'is_active' => $i === 1,
        ]);
    }

    $totalKat = Kategori::count();

    $this->actingAs($admin)
        ->get(route('admin.kategori.index'))
        ->assertOk()
        ->assertSee("Menampilkan 1–10 dari {$totalKat} kategori")
        ->assertSee('Kategori Uji 12');

    $this->actingAs($admin)
        ->get(route('admin.kategori.index', ['page' => 2]))
        ->assertOk()
        ->assertSee("Menampilkan 11–{$totalKat} dari {$totalKat} kategori")
        ->assertSee('Kategori Uji 01');

    $this->actingAs($admin)
        ->get(route('admin.popup.index'))
        ->assertOk()
        ->assertSee('Menampilkan 1–10 dari 12 pop-up')
        ->assertSee('popups/test-12.png');

    $this->actingAs($admin)
        ->get(route('admin.popup.index', ['page' => 2]))
        ->assertOk()
        ->assertSee('Menampilkan 11–12 dari 12 pop-up')
        ->assertSee('popups/test-01.png');
});

test('redesigned concept 1 dashboard renders period analytics, svg chart containers, payment mix, and unpaid orders tab', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $kat = Kategori::firstOrCreate(['nama_kategori' => 'Digital Printing']);
    $service = Produk::create([
        'nama_produk' => 'Cetak Spanduk Express',
        'kategori_id' => $kat->id,
        'type' => 'service',
        'harga' => 75000,
        'stock' => 0,
        'is_active' => true,
    ]);

    // 1. Paid QRIS order
    $this->actingAs($admin)->post(route('admin.orders.store'), [
        'channel' => 'walk_in',
        'customer_name' => 'Andi Wijaya',
        'delivery_method' => 'pickup',
        'initial_payment_amount' => 150000,
        'initial_payment_method' => 'qris',
        'items' => [
            ['produk_id' => $service->id, 'quantity' => 2],
        ],
    ])->assertRedirect();

    // 2. DP order (Menunggu Pelunasan)
    $this->actingAs($admin)->post(route('admin.orders.store'), [
        'channel' => 'whatsapp',
        'customer_name' => 'Citra Dewi',
        'customer_phone' => '081234567890',
        'delivery_method' => 'pickup',
        'initial_payment_amount' => 50000,
        'initial_payment_method' => 'transfer',
        'items' => [
            ['produk_id' => $service->id, 'quantity' => 2],
        ],
    ])->assertRedirect();

    $response = $this->actingAs($admin)->get(route('dashboard'));
    $response->assertOk()
        ->assertSee('id="dashPeriodSwitch"', false)
        ->assertSee('id="dashRevenueChart"', false)
        ->assertSee('id="dashPayDonut"', false)
        ->assertSee('id="dashOrdersTabSwitch"', false)
        ->assertSee('id="dashAnalyticsPayload"', false)
        ->assertSee('Menunggu Pelunasan (1)')
        ->assertSee('Andi Wijaya')
        ->assertSee('Citra Dewi')
        ->assertSee('Rp 200.000') // 150k + 50k revenue in 7d
        ->assertSee('Rp 100.000') // remaining receivable
        ->assertSee('Cetak Spanduk Express');

    $html = $response->getContent();
    expect(preg_match('/<script type="application\/json" id="dashAnalyticsPayload">(.*?)<\/script>/s', $html, $matches))->toBe(1);
    $payload = json_decode($matches[1], true);

    expect($payload)->toHaveKeys(['7d', '30d', 'month'])
        ->and($payload['7d']['revenue'])->toBe(200000)
        ->and($payload['7d']['methods']['qris']['amount'])->toBe(150000)
        ->and($payload['7d']['methods']['transfer']['amount'])->toBe(50000)
        ->and($payload['7d']['top_items'][0]['name'])->toBe('Cetak Spanduk Express')
        ->and($payload['7d']['top_items'][0]['qty'])->toBe(4);
});

test('tablet and mobile responsive layout hooks render across core admin pages', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $kat = Kategori::firstOrCreate(['nama_kategori' => 'Computer']);
    $produk = Produk::create([
        'nama_produk' => 'Kabel LAN Cat6',
        'kategori_id' => $kat->id,
        'type' => 'product',
        'sku' => 'LAN-06',
        'harga' => 25000,
        'stock' => 5,
        'is_active' => true,
    ]);

    $this->actingAs($admin)->post(route('admin.orders.store'), [
        'channel' => 'walk_in',
        'customer_name' => 'Toni',
        'delivery_method' => 'pickup',
        'items' => [['produk_id' => $produk->id, 'quantity' => 1]],
    ])->assertRedirect();

    $order = Order::latest('id')->firstOrFail();

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('syncTabletSidebar', false)
        ->assertSee('col-xl-8', false);

    $this->actingAs($admin)
        ->get(route('admin.orders.index'))
        ->assertOk()
        ->assertSee('d-none d-xl-table-cell', false);

    $this->actingAs($admin)
        ->get(route('admin.orders.create'))
        ->assertOk()
        ->assertSee('col-xl-7', false)
        ->assertSee('posMobileSummaryBar', false)
        ->assertSee('posNotaSection', false);

    $this->actingAs($admin)
        ->get(route('admin.orders.receipt', $order))
        ->assertOk()
        ->assertSee('class="table-responsive"', false);

    Popup::create(['image_path' => 'popups/long-url-sample.png', 'is_active' => false]);
    $this->actingAs($admin)
        ->get(route('admin.popup.index'))
        ->assertOk()
        ->assertSee('d-none d-md-table-cell text-break', false);
});
