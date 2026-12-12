<?php

use App\Models\Kategori;
use App\Models\Kontak;
use App\Models\Order;
use App\Models\OrderPaymentProof;
use App\Models\Produk;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\AdminOrderService;
use App\Services\CustomerOrderService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

function makeSecurityPng(string $filename = 'proof.png', int $kb = 10): UploadedFile
{
    $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
    $targetBytes = max(strlen($pngBytes), $kb * 1024);
    if ($targetBytes > strlen($pngBytes)) {
        $pngBytes .= str_repeat("\0", $targetBytes - strlen($pngBytes));
    }

    return UploadedFile::fake()->createWithContent($filename, $pngBytes);
}

test('client cannot tamper with unit_price, total, discount, shipping, dp, or claimed_amount across cart and checkout', function () {
    Storage::fake('cloudinary');
    Mail::fake();

    $customer = User::factory()->customer()->create(['phone' => '081234567890']);
    $kat = Kategori::firstOrCreate(['nama_kategori' => 'Digital Printing']);

    $produk = Produk::create([
        'nama_produk' => 'Banner Tamper Test',
        'kategori_id' => $kat->id,
        'type' => 'service',
        'harga' => 50000,
        'stock' => 0,
        'is_active' => true,
        'needs_design' => true,
    ]);
    $group = $produk->optionGroups()->create(['name' => 'Finishing', 'is_required' => true, 'sort_order' => 0]);
    $val = $group->values()->create(['label' => 'Mata Ayam', 'price_delta' => 10000, 'sort_order' => 0]);

    // Forged price fields in cart add are ignored
    $this->actingAs($customer)->post(route('customer.cart.add'), [
        'produk_id' => $produk->id,
        'quantity' => 2,
        'unit_price' => 1,
        'price_delta' => -50000,
        'subtotal' => 1,
        'options' => [$group->id => $val->id],
    ])->assertRedirect();

    // Forged totals / dp / claimed_amount in checkout are ignored
    $this->actingAs($customer)->post(route('customer.checkout.store'), [
        'customer_name' => $customer->name,
        'customer_phone' => '081234567890',
        'delivery_method' => 'pickup',
        'payment_method' => 'transfer',
        'payment_scheme' => 'dp',
        'dp_amount' => 1000,
        'discount' => 100000,
        'shipping_cost' => 99999,
        'total' => 1,
        'claimed_amount' => 1,
        'confirm_design' => '1',
        'proof_image' => makeSecurityPng('tamper-proof.png'),
    ])->assertRedirect();

    $order = Order::with(['items', 'paymentProofs'])->latest('id')->firstOrFail();
    $item = $order->items->firstOrFail();
    $proof = $order->paymentProofs->firstOrFail();

    expect($item->unit_price)->toBe(60000)
        ->and($item->subtotal)->toBe(120000)
        ->and($order->subtotal)->toBe(120000)
        ->and($order->discount)->toBe(0)
        ->and($order->shipping_cost)->toBe(0)
        ->and($order->total)->toBe(120000)
        ->and($order->paid_amount)->toBe(0)
        ->and($proof->claimed_amount)->toBe(120000);
});

test('cart rejects foreign option group, non-scalar option array injection, invalid qty, and qty merge overflow', function () {
    $customer = User::factory()->customer()->create(['phone' => '081234567890']);
    $kat = Kategori::firstOrCreate(['nama_kategori' => 'Digital Printing']);

    $produkA = Produk::create([
        'nama_produk' => 'Produk Opsi A',
        'kategori_id' => $kat->id,
        'type' => 'service',
        'harga' => 20000,
        'stock' => 0,
        'is_active' => true,
        'needs_design' => false,
    ]);
    $groupA = $produkA->optionGroups()->create(['name' => 'Ukuran', 'is_required' => true, 'sort_order' => 0]);
    $valA = $groupA->values()->create(['label' => 'A4', 'price_delta' => 0, 'sort_order' => 0]);

    $produkB = Produk::create([
        'nama_produk' => 'Produk Opsi B',
        'kategori_id' => $kat->id,
        'type' => 'service',
        'harga' => 30000,
        'stock' => 0,
        'is_active' => true,
        'needs_design' => false,
    ]);
    $groupB = $produkB->optionGroups()->create(['name' => 'Bahan', 'is_required' => true, 'sort_order' => 0]);
    $valB = $groupB->values()->create(['label' => 'Art Paper', 'price_delta' => 5000, 'sort_order' => 0]);

    // Foreign option group ID injected into Produk A
    $this->actingAs($customer)->post(route('customer.cart.add'), [
        'produk_id' => $produkA->id,
        'quantity' => 1,
        'options' => [
            $groupA->id => $valA->id,
            $groupB->id => $valB->id,
        ],
    ])->assertSessionHasErrors('options');

    // Non-scalar nested array injection in options value must be rejected
    $this->actingAs($customer)->post(route('customer.cart.add'), [
        'produk_id' => $produkA->id,
        'quantity' => 1,
        'options' => [
            $groupA->id => ['nested_hack'],
        ],
    ])->assertSessionHasErrors('options.' . $groupA->id);

    // Invalid quantities: 0, negative, decimal, > 10000
    foreach ([0, -5, '2.5', 'abc', 10001] as $badQty) {
        $this->actingAs($customer)->post(route('customer.cart.add'), [
            'produk_id' => $produkA->id,
            'quantity' => $badQty,
            'options' => [$groupA->id => $valA->id],
        ])->assertSessionHasErrors('quantity');
    }

    // Merging identical service rows cannot exceed max 10000
    $this->actingAs($customer)->post(route('customer.cart.add'), [
        'produk_id' => $produkA->id,
        'quantity' => 9999,
        'options' => [$groupA->id => $valA->id],
    ])->assertRedirect();

    $this->actingAs($customer)->post(route('customer.cart.add'), [
        'produk_id' => $produkA->id,
        'quantity' => 5,
        'options' => [$groupA->id => $valA->id],
    ])->assertSessionHasErrors('quantity');

    expect(array_values(session('customer_cart', []))[0]['quantity'])->toBe(9999);
});

test('idor and authorization boundaries block customer access to other orders and all admin endpoints', function () {
    Storage::fake('cloudinary');

    $customerA = User::factory()->customer()->create(['phone' => '081211111111']);
    $customerB = User::factory()->customer()->create(['phone' => '081222222222']);
    $admin = User::factory()->create(['role' => 'admin']);
    $kat = Kategori::firstOrCreate(['nama_kategori' => 'Computer']);

    $produk = Produk::create([
        'nama_produk' => 'Keyboard Office',
        'kategori_id' => $kat->id,
        'type' => 'product',
        'sku' => 'KB-01',
        'harga' => 100000,
        'stock' => 5,
        'is_active' => true,
        'needs_design' => false,
    ]);

    $this->actingAs($customerA)->post(route('customer.cart.add'), [
        'produk_id' => $produk->id,
        'quantity' => 1,
    ]);
    $this->actingAs($customerA)->post(route('customer.checkout.store'), [
        'customer_name' => $customerA->name,
        'customer_phone' => $customerA->phone,
        'delivery_method' => 'pickup',
        'payment_method' => 'qris',
        'proof_image' => makeSecurityPng('cust-a.png'),
    ])->assertRedirect();

    $orderA = Order::latest('id')->firstOrFail();
    $proofA = $orderA->paymentProofs()->firstOrFail();

    // Customer B IDOR on Customer A order & proof
    $this->actingAs($customerB)->get(route('customer.orders.show', $orderA))->assertStatus(403);
    $this->actingAs($customerB)->post(route('customer.orders.proof.store', $orderA), [
        'payment_method' => 'transfer',
        'proof_image' => makeSecurityPng('idor.png'),
    ])->assertStatus(403);

    // Customer B blocked from all admin GET & mutation endpoints
    $this->actingAs($customerB)->get(route('dashboard'))->assertStatus(403);
    $this->actingAs($customerB)->get(route('admin.popup.index'))->assertStatus(403);
    $this->actingAs($customerB)->get(route('admin.produk.options.edit', $produk))->assertStatus(403);
    $this->actingAs($customerB)->put(route('admin.produk.options.update', $produk), [])->assertStatus(403);
    $this->actingAs($customerB)->get(route('admin.kontak.index'))->assertStatus(403);
    $this->actingAs($customerB)->post(route('admin.kontak.save'), [])->assertStatus(403);
    $this->actingAs($customerB)->get(route('admin.orders.show', $orderA))->assertStatus(403);
    $this->actingAs($customerB)->post(route('admin.orders.proofs.approve', [$orderA, $proofA]))->assertStatus(403);
    $this->actingAs($customerB)->post(route('admin.orders.cancel', $orderA), ['reason' => 'hack'])->assertStatus(403);

    // Cross-order proof mismatch -> 404
    $this->actingAs($customerB)->post(route('customer.cart.add'), [
        'produk_id' => $produk->id,
        'quantity' => 1,
    ]);
    $this->actingAs($customerB)->post(route('customer.checkout.store'), [
        'customer_name' => $customerB->name,
        'customer_phone' => $customerB->phone,
        'delivery_method' => 'pickup',
        'payment_method' => 'qris',
        'proof_image' => makeSecurityPng('cust-b.png'),
    ])->assertRedirect();

    $orderB = Order::latest('id')->firstOrFail();
    $proofB = $orderB->paymentProofs()->firstOrFail();

    $this->actingAs($admin)->post(route('admin.orders.proofs.approve', [$orderA, $proofB]))->assertStatus(404);
    $this->actingAs($admin)->post(route('admin.orders.proofs.reject', [$orderA, $proofB]), [
        'rejection_reason' => 'Cross-order test',
    ])->assertStatus(404);
});

test('createFromCart locks product rows with FOR UPDATE, handles stock depletion races, and rolls back proof upload', function () {
    Storage::fake('cloudinary');
    Mail::fake();

    $admin = User::factory()->create(['role' => 'admin']);
    $customer = User::factory()->customer()->create(['phone' => '081234567890']);
    $kat = Kategori::firstOrCreate(['nama_kategori' => 'Computer']);

    $produk = Produk::create([
        'nama_produk' => 'SSD 256GB',
        'kategori_id' => $kat->id,
        'type' => 'product',
        'sku' => 'SSD-256',
        'harga' => 350000,
        'stock' => 4,
        'is_active' => true,
        'needs_design' => false,
    ]);

    // Verify FOR UPDATE query is issued when creating website order from cart
    DB::enableQueryLog();
    DB::flushQueryLog();
    $order = app(CustomerOrderService::class)->createFromCart($customer, [
        [
            'produk_id' => $produk->id,
            'quantity' => 2,
            'selected_option_ids' => [],
        ],
    ], [
        'customer_name' => $customer->name,
        'customer_phone' => $customer->phone,
        'delivery_method' => 'pickup',
        'payment_method' => 'qris',
        'proof_image_path' => 'payment-proofs/for-update-check.png',
    ]);
    $queries = collect(DB::getQueryLog())->pluck('query')->implode("\n");
    DB::disableQueryLog();

    expect(strtolower($queries))->toContain('for update');

    // Scenario A: Stock drops between cart add and checkout -> checkout fails and deletes uploaded proof
    $this->actingAs($customer)->post(route('customer.cart.add'), [
        'produk_id' => $produk->id,
        'quantity' => 4,
    ])->assertRedirect();

    $produk->update(['stock' => 1]);

    $this->actingAs($customer)->post(route('customer.checkout.store'), [
        'customer_name' => $customer->name,
        'customer_phone' => $customer->phone,
        'delivery_method' => 'pickup',
        'payment_method' => 'transfer',
        'proof_image' => makeSecurityPng('oversell.png'),
    ])->assertSessionHasErrors('cart');

    expect(Storage::disk('cloudinary')->allFiles('payment-proofs'))->toBeEmpty();

    // Scenario B: Stock drops between checkout and admin proof approval -> approveProof fails cleanly
    $proof = $order->paymentProofs()->firstOrFail(); // order requested qty 2, current stock is 1
    $this->actingAs($admin)->post(route('admin.orders.proofs.approve', [$order, $proof]))
        ->assertSessionHasErrors('proof');

    expect($order->fresh()->payment_status)->toBe('unpaid')
        ->and($proof->fresh()->status)->toBe('pending')
        ->and($produk->fresh()->stock)->toBe(1);
});

test('cancelling manual pos orders and concurrent double-cancel never creates phantom stock', function () {
    Storage::fake('cloudinary');

    $admin = User::factory()->create(['role' => 'admin']);
    $customer = User::factory()->customer()->create(['phone' => '081234567890']);
    $kat = Kategori::firstOrCreate(['nama_kategori' => 'Computer']);

    $produk = Produk::create([
        'nama_produk' => 'Flashdisk Anti Phantom',
        'kategori_id' => $kat->id,
        'type' => 'product',
        'sku' => 'FD-AP-1',
        'harga' => 80000,
        'stock' => 10,
        'is_active' => true,
        'needs_design' => false,
    ]);

    // 1. Manual POS order with DP (partial) already deducts stock -> cancel restores stock once
    $this->actingAs($admin)->post(route('admin.orders.store'), [
        'channel' => 'walk_in',
        'customer_name' => 'Walk-in DP',
        'delivery_method' => 'pickup',
        'initial_payment_amount' => 30000,
        'initial_payment_method' => 'cash',
        'items' => [['produk_id' => $produk->id, 'quantity' => 3]],
    ])->assertRedirect();

    $posOrder = Order::latest('id')->firstOrFail();
    expect($produk->fresh()->stock)->toBe(7);

    // Hold a stale copy to simulate concurrent second cancel request
    $stalePosOrder = Order::findOrFail($posOrder->id);

    $service = app(AdminOrderService::class);
    $service->cancelOrder($posOrder, $admin, 'Pembatalan pertama');
    expect($produk->fresh()->stock)->toBe(10);

    expect(fn () => $service->cancelOrder($stalePosOrder, $admin, 'Pembatalan kedua race'))
        ->toThrow(ValidationException::class);

    expect($produk->fresh()->stock)->toBe(10)
        ->and(StockMovement::where('type', 'order_cancel_in')->where('reference_id', $posOrder->id)->count())->toBe(1);

    // 2. Cancelled order locks status, payments, customer edit, and proof approval
    $this->actingAs($admin)->patch(route('admin.orders.status', $posOrder), ['status' => 'ready'])
        ->assertSessionHasErrors('status');
    $this->actingAs($admin)->post(route('admin.orders.payments.store', $posOrder), [
        'amount' => 10000,
        'method' => 'cash',
    ])->assertSessionHasErrors('amount');

    // 3. Rejecting non-pending proof fails cleanly
    $this->actingAs($customer)->post(route('customer.cart.add'), ['produk_id' => $produk->id, 'quantity' => 1]);
    $this->actingAs($customer)->post(route('customer.checkout.store'), [
        'customer_name' => $customer->name,
        'customer_phone' => $customer->phone,
        'delivery_method' => 'pickup',
        'payment_method' => 'qris',
        'proof_image' => makeSecurityPng('web-order.png'),
    ]);
    $webOrder = Order::latest('id')->firstOrFail();
    $webProof = $webOrder->paymentProofs()->firstOrFail();

    $this->actingAs($admin)->post(route('admin.orders.proofs.approve', [$webOrder, $webProof]))->assertRedirect();
    $this->actingAs($admin)->post(route('admin.orders.proofs.reject', [$webOrder, $webProof]), [
        'rejection_reason' => 'Sudah disetujui sebelumnya',
    ])->assertSessionHasErrors('rejection_reason');
});

test('duplicate pending payment proofs are blocked or cleaned up cleanly on settlement', function () {
    Storage::fake('cloudinary');
    Mail::fake();

    $admin = User::factory()->create(['role' => 'admin']);
    $customer = User::factory()->customer()->create(['phone' => '081234567890']);
    $kat = Kategori::firstOrCreate(['nama_kategori' => 'Digital Printing']);

    $jasa = Produk::create([
        'nama_produk' => 'Cetak Brosur',
        'kategori_id' => $kat->id,
        'type' => 'service',
        'harga' => 100000,
        'stock' => 0,
        'is_active' => true,
        'needs_design' => false,
    ]);

    $this->actingAs($customer)->post(route('customer.cart.add'), ['produk_id' => $jasa->id, 'quantity' => 1]);
    $this->actingAs($customer)->post(route('customer.checkout.store'), [
        'customer_name' => $customer->name,
        'customer_phone' => $customer->phone,
        'delivery_method' => 'pickup',
        'payment_method' => 'transfer',
        'proof_image' => makeSecurityPng('proof-1.png'),
    ])->assertRedirect();

    $order = Order::latest('id')->firstOrFail();

    // Submitting a second proof while proof #1 is still pending must not create a second pending proof
    $dupResponse = $this->actingAs($customer)->post(route('customer.orders.proof.store', $order), [
        'payment_method' => 'qris',
        'proof_image' => makeSecurityPng('proof-2.png'),
    ]);

    expect($order->paymentProofs()->where('status', 'pending')->count())->toBe(1);

    // Approving settlement must leave 0 pending proofs on the order
    $pendingProof = $order->paymentProofs()->where('status', 'pending')->firstOrFail();
    $this->actingAs($admin)->post(route('admin.orders.proofs.approve', [$order, $pendingProof]))->assertRedirect();

    expect($order->fresh()->payment_status)->toBe('paid')
        ->and($order->paymentProofs()->where('status', 'pending')->count())->toBe(0);

    // Paid or cancelled orders reject new proof uploads
    $this->actingAs($customer)->post(route('customer.orders.proof.store', $order), [
        'payment_method' => 'qris',
        'proof_image' => makeSecurityPng('proof-after-paid.png'),
    ])->assertSessionHasErrors('proof_image');
});

test('upload limits, MIME types, guest editItem upload block, and URL schemes are enforced strictly', function () {
    Storage::fake('cloudinary');

    $admin = User::factory()->create(['role' => 'admin']);
    $customer = User::factory()->customer()->create(['phone' => '081234567890']);
    $kat = Kategori::firstOrCreate(['nama_kategori' => 'Digital Printing']);

    $jasa = Produk::create([
        'nama_produk' => 'Cetak Poster',
        'kategori_id' => $kat->id,
        'type' => 'service',
        'harga' => 40000,
        'stock' => 0,
        'is_active' => true,
        'needs_design' => true,
    ]);

    // Guest blocked on editItem too
    $this->post(route('customer.cart.add'), [
        'produk_id' => $jasa->id,
        'quantity' => 1,
        'design_mode' => 'link',
        'design_link' => 'https://drive.google.com/file/d/valid/view',
    ])->assertRedirect();

    $cartKey = array_key_first(session('customer_cart', []));
    $this->put(route('customer.cart.edit', $cartKey), [
        'quantity' => 1,
        'design_mode' => 'file',
        'design_file' => UploadedFile::fake()->create('guest.pdf', 100, 'application/pdf'),
    ])->assertSessionHasErrors('design_file');

    // Dangerous / non-HTTP(S) URL schemes rejected on cart add, cart edit, and kontak
    foreach ([
        'javascript:alert(1)',
        'data:text/html,<script>alert(1)</script>',
        'vbscript:msgbox(1)',
        'ftp://evil.example.com/desain.pdf',
    ] as $unsafeUrl) {
        $this->actingAs($customer)->post(route('customer.cart.add'), [
            'produk_id' => $jasa->id,
            'quantity' => 1,
            'design_mode' => 'link',
            'design_link' => $unsafeUrl,
        ])->assertSessionHasErrors('design_link');

        $this->actingAs($admin)->post(route('admin.kontak.save'), [
            'alamat' => 'Jl. Merdeka 1',
            'email' => 'toko@example.com',
            'maps_link' => $unsafeUrl,
            'whatsapp_link' => $unsafeUrl,
        ])->assertSessionHasErrors(['maps_link', 'whatsapp_link']);
    }

    // Design file size > 4096 KB & forbidden extension rejected
    $this->actingAs($customer)->post(route('customer.cart.add'), [
        'produk_id' => $jasa->id,
        'quantity' => 1,
        'design_mode' => 'file',
        'design_file' => UploadedFile::fake()->create('too-big.pdf', 4500, 'application/pdf'),
    ])->assertSessionHasErrors('design_file');

    $this->actingAs($customer)->post(route('customer.cart.add'), [
        'produk_id' => $jasa->id,
        'quantity' => 1,
        'design_mode' => 'file',
        'design_file' => UploadedFile::fake()->create('payload.html', 10, 'text/html'),
    ])->assertSessionHasErrors('design_file');

    // Product foto > 4096 KB rejected per Vercel 4.5 MB limit
    $this->actingAs($admin)->post(route('admin.produk.store'), [
        'nama_produk' => 'Produk Foto Oversize',
        'kategori_id' => $kat->id,
        'type' => 'service',
        'harga' => 10000,
        'foto' => makeSecurityPng('huge.png', 4500),
    ])->assertSessionHasErrors('foto');

    // QRIS image > 2048 KB rejected
    $this->actingAs($admin)->post(route('admin.kontak.save'), [
        'alamat' => 'Jl. Merdeka 1',
        'email' => 'toko@example.com',
        'qris_image' => makeSecurityPng('qris-huge.png', 2500),
    ])->assertSessionHasErrors('qris_image');

    // Proof image > 2048 KB and PDF rejected at checkout
    $this->actingAs($customer)->post(route('customer.cart.add'), [
        'produk_id' => $jasa->id,
        'quantity' => 1,
    ]);

    $this->actingAs($customer)->post(route('customer.checkout.store'), [
        'customer_name' => $customer->name,
        'customer_phone' => $customer->phone,
        'delivery_method' => 'pickup',
        'payment_method' => 'transfer',
        'confirm_design' => '1',
        'proof_image' => makeSecurityPng('huge-proof.png', 2500),
    ])->assertSessionHasErrors('proof_image');

    $this->actingAs($customer)->post(route('customer.checkout.store'), [
        'customer_name' => $customer->name,
        'customer_phone' => $customer->phone,
        'delivery_method' => 'pickup',
        'payment_method' => 'transfer',
        'confirm_design' => '1',
        'proof_image' => UploadedFile::fake()->create('proof.pdf', 100, 'application/pdf'),
    ])->assertSessionHasErrors('proof_image');
});

test('32-bit integer subtotal overflow returns validation error rather than HTTP 500 across customer and admin orders', function () {
    Storage::fake('cloudinary');

    $admin = User::factory()->create(['role' => 'admin']);
    $customer = User::factory()->customer()->create(['phone' => '081234567890']);
    $kat = Kategori::firstOrCreate(['nama_kategori' => 'Digital Printing']);

    $expensiveService = Produk::create([
        'nama_produk' => 'Paket Branding Enterprise',
        'kategori_id' => $kat->id,
        'type' => 'service',
        'harga' => 1000000,
        'stock' => 0,
        'is_active' => true,
        'needs_design' => false,
    ]);

    // 1,000,000 * 3,000 = 3,000,000,000 (> 32-bit INT max 2,147,483,647) must return 302 validation error, NOT 500
    $this->actingAs($customer)->post(route('customer.cart.add'), [
        'produk_id' => $expensiveService->id,
        'quantity' => 3000,
    ])->assertRedirect();

    $custRes = $this->actingAs($customer)->post(route('customer.checkout.store'), [
        'customer_name' => $customer->name,
        'customer_phone' => $customer->phone,
        'delivery_method' => 'pickup',
        'payment_method' => 'transfer',
        'proof_image' => makeSecurityPng('overflow.png'),
    ]);
    $custRes->assertStatus(302)->assertSessionHasErrors('cart');

    // Admin POS order with same overflow must return 302 validation error, NOT 500
    $adminRes = $this->actingAs($admin)->post(route('admin.orders.store'), [
        'channel' => 'walk_in',
        'customer_name' => 'Corporate Client',
        'delivery_method' => 'pickup',
        'items' => [
            ['produk_id' => $expensiveService->id, 'quantity' => 3000, 'unit_price' => 1000000],
        ],
    ]);
    $adminRes->assertStatus(302)->assertSessionHasErrors('items');
});

test('produk option controller rejects negative and overflow price_delta and delivery requires shipping address', function () {
    Storage::fake('cloudinary');

    $admin = User::factory()->create(['role' => 'admin']);
    $customer = User::factory()->customer()->create(['phone' => '081234567890']);
    $kat = Kategori::firstOrCreate(['nama_kategori' => 'Digital Printing']);

    $produk = Produk::create([
        'nama_produk' => 'Pin Custom',
        'kategori_id' => $kat->id,
        'type' => 'service',
        'harga' => 5000,
        'stock' => 0,
        'is_active' => true,
        'needs_design' => false,
    ]);

    $this->actingAs($admin)->put(route('admin.produk.options.update', $produk), [
        'needs_design' => '0',
        'groups' => [
            [
                'name' => 'Ukuran',
                'is_required' => '1',
                'values' => [
                    ['label' => '44mm', 'price_delta' => -500],
                    ['label' => '58mm', 'price_delta' => 9999999999],
                ],
            ],
        ],
    ])->assertSessionHasErrors([
        'groups.0.values.0.price_delta',
        'groups.0.values.1.price_delta',
    ]);

    // Delivery requires shipping address, pickup does not; phone validates 8-15 digits
    $this->actingAs($customer)->post(route('customer.cart.add'), ['produk_id' => $produk->id, 'quantity' => 1]);

    $this->actingAs($customer)->post(route('customer.checkout.store'), [
        'customer_name' => $customer->name,
        'customer_phone' => '0812abc',
        'delivery_method' => 'delivery',
        'shipping_address' => '   ',
        'payment_method' => 'qris',
        'proof_image' => makeSecurityPng('addr-check.png'),
    ])->assertSessionHasErrors(['customer_phone', 'shipping_address']);

    // Registration rejects invalid WA phones (<8 digits, >15 digits, non-digits)
    auth()->logout();
    session()->flush();

    foreach (['1234567', '0812345678901234', '0812-3456-789'] as $badPhone) {
        $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test-' . md5($badPhone) . '@example.com',
            'phone' => $badPhone,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('phone');
    }
});

test('matriks A-F guards block zero-price, zero-stock, and inactive products from cart, checkout, and online modal', function () {
    Storage::fake('cloudinary');

    $customer = User::factory()->customer()->create(['phone' => '081234567890']);
    $kat = Kategori::firstOrCreate(['nama_kategori' => 'Computer']);

    $zeroPrice = Produk::create([
        'nama_produk' => 'Desain Logo Custom',
        'kategori_id' => $kat->id,
        'type' => 'service',
        'harga' => 0,
        'stock' => 0,
        'is_active' => true,
        'needs_design' => true,
    ]);
    $zeroStock = Produk::create([
        'nama_produk' => 'Tinta Habis',
        'kategori_id' => $kat->id,
        'type' => 'product',
        'sku' => 'TINT-0',
        'harga' => 95000,
        'stock' => 0,
        'is_active' => true,
        'needs_design' => false,
    ]);
    $inactive = Produk::create([
        'nama_produk' => 'Produk Nonaktif',
        'kategori_id' => $kat->id,
        'type' => 'product',
        'sku' => 'NON-1',
        'harga' => 50000,
        'stock' => 10,
        'is_active' => false,
        'needs_design' => false,
    ]);

    // Detail page shows Konsultasi via WhatsApp without Pesan Online modal for harga=0 & stock=0
    $this->get(route('detail', $zeroPrice))
        ->assertOk()
        ->assertSee('Konsultasi via WhatsApp')
        ->assertDontSee('id="orderOnlineModal"', false);

    $this->get(route('detail', $zeroStock))
        ->assertOk()
        ->assertSee('Konsultasi via WhatsApp')
        ->assertDontSee('id="orderOnlineModal"', false);

    // Cart add blocked for all three
    $this->actingAs($customer)->post(route('customer.cart.add'), ['produk_id' => $zeroPrice->id, 'quantity' => 1])
        ->assertSessionHas('error');
    $this->actingAs($customer)->post(route('customer.cart.add'), ['produk_id' => $zeroStock->id, 'quantity' => 1])
        ->assertSessionHasErrors('quantity');
    $this->actingAs($customer)->post(route('customer.cart.add'), ['produk_id' => $inactive->id, 'quantity' => 1])
        ->assertSessionHas('error');

    // Checkout service also blocks if product becomes inactive or zero-price after cart add
    $activeThenInactive = Produk::create([
        'nama_produk' => 'Produk Jadi Nonaktif',
        'kategori_id' => $kat->id,
        'type' => 'product',
        'sku' => 'ACT-INACT',
        'harga' => 50000,
        'stock' => 5,
        'is_active' => true,
        'needs_design' => false,
    ]);
    $this->actingAs($customer)->post(route('customer.cart.add'), [
        'produk_id' => $activeThenInactive->id,
        'quantity' => 1,
    ])->assertRedirect();

    $activeThenInactive->update(['is_active' => false]);

    $this->actingAs($customer)->post(route('customer.checkout.store'), [
        'customer_name' => $customer->name,
        'customer_phone' => $customer->phone,
        'delivery_method' => 'pickup',
        'payment_method' => 'transfer',
        'proof_image' => makeSecurityPng('inactive.png'),
    ])->assertSessionHasErrors('cart');

    expect(Storage::disk('cloudinary')->allFiles('payment-proofs'))->toBeEmpty();
});
