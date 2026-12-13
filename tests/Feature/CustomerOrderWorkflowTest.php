<?php

use App\Mail\OrderInvoiceMail;
use App\Models\Kategori;
use App\Models\Kontak;
use App\Models\Order;
use App\Models\OrderPaymentProof;
use App\Models\Produk;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

function fakePngUpload(string $filename = 'proof.png'): UploadedFile
{
    $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

    return UploadedFile::fake()->createWithContent($filename, $pngBytes);
}

test('customer registration creates customer role with phone and blocks admin access with 403', function () {
    $response = $this->post('/register', [
        'name' => 'Siti Pembeli',
        'email' => 'siti@example.com',
        'phone' => '081234567890',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $response->assertRedirect(route('customer.orders.index', absolute: false));

    $user = User::where('email', 'siti@example.com')->firstOrFail();
    expect($user->role)->toBe('customer')
        ->and($user->phone)->toBe('081234567890')
        ->and($user->isCustomer())->toBeTrue();

    $this->actingAs($user)->get(route('dashboard'))->assertStatus(403);
    $this->actingAs($user)->get(route('admin.orders.index'))->assertStatus(403);
});

test('guest can add item to cart and persists through login or registration into checkout', function () {
    $kategori = Kategori::firstOrCreate(['nama_kategori' => 'Digital Printing']);
    $spanduk = Produk::create([
        'nama_produk' => 'Cetak Spanduk Flexi',
        'kategori_id' => $kategori->id,
        'type' => 'service',
        'harga' => 25000,
        'stock' => 0,
        'is_active' => true,
    ]);

    // Guest klik Pesan Sekarang dengan link desain -> masuk session cart lalu diarahkan ke login
    $this->post(route('customer.cart.add'), [
        'produk_id' => $spanduk->id,
        'quantity' => 3,
        'notes' => 'Finishing mata ayam 4 sudut',
        'design_mode' => 'link',
        'design_link' => 'https://drive.google.com/file/d/contoh123/view',
        'action' => 'buy_now',
    ])->assertRedirect(route('customer.checkout'));

    // Guest tetap bisa buka halaman keranjang
    $this->get(route('customer.cart.index'))
        ->assertStatus(200)
        ->assertSee('Cetak Spanduk Flexi')
        ->assertSee('Rp 75.000');

    // Akses /checkout & /pesanan-saya saat guest harus diarahkan ke /login
    $this->get(route('customer.orders.index'))->assertRedirect(route('login'));
    $this->get(route('customer.checkout'))->assertRedirect(route('login'));

    // Guest pindah ke register dan daftar akun -> langsung intended ke /checkout membawa keranjang
    $registerResp = $this->post('/register', [
        'name' => 'Andi Guest',
        'email' => 'andi@example.com',
        'phone' => '081298765432',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $registerResp->assertRedirect(route('customer.checkout', absolute: false));

    // Item keranjang guest masih utuh di halaman /checkout
    $this->get(route('customer.checkout'))
        ->assertStatus(200)
        ->assertSee('Cetak Spanduk Flexi')
        ->assertSee('Rp 75.000');
});

test('guest file upload is blocked for anti-spam while authenticated customer can manage cart and design file', function () {
    Storage::fake('cloudinary');

    $kategori = Kategori::firstOrCreate(['nama_kategori' => 'Digital Printing']);
    $kartuNama = Produk::create([
        'nama_produk' => 'Cetak Kartu Nama',
        'kategori_id' => $kategori->id,
        'type' => 'service',
        'harga' => 45000,
        'stock' => 0,
        'is_active' => true,
    ]);

    $fakePdf = UploadedFile::fake()->create('desain-kartu.pdf', 512, 'application/pdf');

    // Guest mengirim design_file harus ditolak
    $this->post(route('customer.cart.add'), [
        'produk_id' => $kartuNama->id,
        'quantity' => 2,
        'design_mode' => 'file',
        'design_file' => $fakePdf,
    ])->assertSessionHasErrors('design_file');

    // Customer login bisa upload file desain & update/hapus item keranjang
    $customer = User::factory()->customer()->create(['phone' => '08123456789']);

    $this->actingAs($customer)->post(route('customer.cart.add'), [
        'produk_id' => $kartuNama->id,
        'quantity' => 2,
        'design_mode' => 'file',
        'design_file' => UploadedFile::fake()->create('desain-kartu.pdf', 512, 'application/pdf'),
    ])->assertRedirect();

    $cart = session('customer_cart', []);
    expect($cart)->toHaveCount(1);
    $itemKey = array_key_first($cart);
    expect($cart[$itemKey]['design_file_path'])->not->toBeNull();
    Storage::disk('cloudinary')->assertExists($cart[$itemKey]['design_file_path']);

    // Update qty
    $this->actingAs($customer)
        ->patch(route('customer.cart.update', $itemKey), ['quantity' => 4])
        ->assertRedirect(route('customer.cart.index'));
    expect(session("customer_cart.{$itemKey}.quantity"))->toBe(4);

    // Remove item
    $this->actingAs($customer)
        ->delete(route('customer.cart.remove', $itemKey))
        ->assertRedirect(route('customer.cart.index'));
    expect(session('customer_cart', []))->toBeEmpty();
});

test('customer checkout creates website order without deducting physical stock until admin approves payment proof', function () {
    Storage::fake('cloudinary');
    Mail::fake();

    $admin = User::factory()->create(['role' => 'admin']);
    $customerA = User::factory()->customer()->create(['name' => 'Rina Customer', 'email' => 'rina@example.com', 'phone' => '081211122233']);
    $customerB = User::factory()->customer()->create(['name' => 'Budi Lain', 'email' => 'budi@example.com', 'phone' => '081299988877']);

    $katComputer = Kategori::firstOrCreate(['nama_kategori' => 'Computer']);
    $flashdisk = Produk::create([
        'nama_produk' => 'Flashdisk 32GB',
        'kategori_id' => $katComputer->id,
        'type' => 'product',
        'sku' => 'FD-32',
        'harga' => 100000,
        'cost_price' => 65000,
        'stock' => 10,
        'min_stock' => 2,
        'is_active' => true,
    ]);

    // Tambah ke keranjang sebagai customerA (2 x 100.000 = 200.000)
    $this->actingAs($customerA)->post(route('customer.cart.add'), [
        'produk_id' => $flashdisk->id,
        'quantity' => 2,
        'design_mode' => 'link',
        'design_link' => 'https://canva.com/design/abc',
    ]);

    // Checkout tanpa bukti bayar harus ditolak (wajib upload bukti)
    $this->actingAs($customerA)->post(route('customer.checkout.store'), [
        'customer_name' => 'Rina Customer',
        'customer_phone' => '081211122233',
        'delivery_method' => 'pickup',
        'payment_method' => 'transfer',
    ])->assertSessionHasErrors('proof_image');

    // Checkout wajib Lunas 100% (Rp 200.000) + bukti transfer
    $checkoutResp = $this->actingAs($customerA)->post(route('customer.checkout.store'), [
        'customer_name' => 'Rina Customer',
        'customer_phone' => '081211122233',
        'delivery_method' => 'pickup',
        'payment_method' => 'transfer',
        'proof_image' => fakePngUpload('bukti-lunas.png'),
        'payment_notes' => 'Transfer BCA Lunas',
    ]);

    $order = Order::firstOrFail();
    $checkoutResp->assertRedirect(route('customer.orders.show', $order));

    expect($order->channel)->toBe('website')
        ->and($order->customer_id)->toBe($customerA->id)
        ->and($order->customer_email)->toBe('rina@example.com')
        ->and($order->total)->toBe(200000)
        ->and($order->paid_amount)->toBe(0)
        ->and($order->payment_status)->toBe('unpaid')
        ->and($order->stock_deducted_at)->toBeNull()
        ->and($flashdisk->fresh()->stock)->toBe(10); // Stok BELUM berkurang

    $proof = OrderPaymentProof::firstOrFail();
    expect($proof->status)->toBe('pending')
        ->and($proof->claimed_amount)->toBe(200000);

    Mail::assertSent(OrderInvoiceMail::class, fn (OrderInvoiceMail $mail) => $mail->hasTo('rina@example.com') && $mail->mailType === 'created');

    // Isolasi akses customer B -> 403
    $this->actingAs($customerB)->get(route('customer.orders.show', $order))->assertStatus(403);
    $this->actingAs($customerB)->post(route('customer.orders.proof.store', $order), [
        'payment_method' => 'qris',
        'proof_image' => fakePngUpload('hacker.png'),
    ])->assertStatus(403);

    // Pastikan halaman detail produk, detail order admin (dengan pending proof), dan nota website render bersih
    $this->actingAs($customerA)->get(route('detail', $flashdisk))
        ->assertStatus(200)
        ->assertSee('orderOnlineModal', false)
        ->assertSee('Pesan Online');
    $this->actingAs($admin)->get(route('admin.orders.show', $order))
        ->assertStatus(200)
        ->assertSee('Verifikasi Bukti Pembayaran')
        ->assertSee('Setujui Pembayaran')
        ->assertSee('Tolak Bukti')
        ->assertSee('rejectProofForm', false);
    $this->actingAs($admin)->get(route('admin.orders.receipt', $order))->assertStatus(200)->assertSee('Website');

    // Admin approve bukti bayar lunas
    $this->actingAs($admin)->post(route('admin.orders.proofs.approve', [$order, $proof]), [
        'verified_amount' => 200000,
    ])->assertRedirect(route('admin.orders.show', $order));

    $order->refresh();
    $proof->refresh();

    expect($proof->status)->toBe('approved')
        ->and($proof->order_payment_id)->not->toBeNull()
        ->and($order->paid_amount)->toBe(200000)
        ->and($order->payment_status)->toBe('paid')
        ->and($order->stock_deducted_at)->not->toBeNull()
        ->and($flashdisk->fresh()->stock)->toBe(8)
        ->and(StockMovement::where('type', 'order_out')->where('reference_id', $order->id)->count())->toBe(1);

    Mail::assertSent(OrderInvoiceMail::class, fn (OrderInvoiceMail $mail) => $mail->hasTo('rina@example.com') && $mail->mailType === 'payment_approved');

    // Idempotensi: approve ulang bukti yang sama harus ditolak
    $this->actingAs($admin)->post(route('admin.orders.proofs.approve', [$order, $proof]), [
        'verified_amount' => 200000,
    ])->assertSessionHasErrors('proof');
    expect($flashdisk->fresh()->stock)->toBe(8);
});

test('cancelling unverified website order does not add phantom stock, while approved website order restores stock', function () {
    Storage::fake('cloudinary');

    $admin = User::factory()->create(['role' => 'admin']);
    $customer = User::factory()->customer()->create(['phone' => '08123456789']);
    $katComputer = Kategori::firstOrCreate(['nama_kategori' => 'Computer']);

    $mouse = Produk::create([
        'nama_produk' => 'Mouse Silent',
        'kategori_id' => $katComputer->id,
        'type' => 'product',
        'sku' => 'MS-01',
        'harga' => 90000,
        'cost_price' => 50000,
        'stock' => 5,
        'min_stock' => 1,
        'is_active' => true,
    ]);

    // 1. Order Website belum disetujui (stock_deducted_at = null) -> dibatalkan
    $this->actingAs($customer)->post(route('customer.cart.add'), [
        'produk_id' => $mouse->id,
        'quantity' => 2,
    ]);
    $this->actingAs($customer)->post(route('customer.checkout.store'), [
        'customer_name' => $customer->name,
        'customer_phone' => $customer->phone,
        'delivery_method' => 'pickup',
        'payment_option' => 'full',
        'payment_method' => 'qris',
        'claimed_amount' => 180000,
        'proof_image' => fakePngUpload('qris-1.png'),
    ]);

    $unverifiedOrder = Order::latest('id')->firstOrFail();
    $this->actingAs($admin)->post(route('admin.orders.cancel', $unverifiedOrder), [
        'reason' => 'Pelanggan tidak jadi order',
    ])->assertRedirect();

    expect($mouse->fresh()->stock)->toBe(5) // Tidak boleh jadi 7!
        ->and($unverifiedOrder->paymentProofs()->first()->status)->toBe('rejected');

    // 2. Order Website yang SUDAH disetujui (stok terpotong jadi 3) -> dibatalkan -> stok kembali jadi 5
    $this->actingAs($customer)->post(route('customer.cart.add'), [
        'produk_id' => $mouse->id,
        'quantity' => 2,
    ]);
    $this->actingAs($customer)->post(route('customer.checkout.store'), [
        'customer_name' => $customer->name,
        'customer_phone' => $customer->phone,
        'delivery_method' => 'pickup',
        'payment_option' => 'full',
        'payment_method' => 'qris',
        'claimed_amount' => 180000,
        'proof_image' => fakePngUpload('qris-2.png'),
    ]);

    $approvedOrder = Order::latest('id')->firstOrFail();
    $approvedProof = $approvedOrder->paymentProofs()->firstOrFail();

    $this->actingAs($admin)->post(route('admin.orders.proofs.approve', [$approvedOrder, $approvedProof]))->assertRedirect();
    expect($mouse->fresh()->stock)->toBe(3);

    $this->actingAs($admin)->post(route('admin.orders.cancel', $approvedOrder), [
        'reason' => 'Stok bermasalah, refund manual',
    ])->assertRedirect();

    expect($mouse->fresh()->stock)->toBe(5)
        ->and(StockMovement::where('type', 'order_cancel_in')->where('reference_id', $approvedOrder->id)->count())->toBe(1);
});

test('admin can reject payment proof with reason and customer can upload new proof', function () {
    Storage::fake('cloudinary');

    $admin = User::factory()->create(['role' => 'admin']);
    $customer = User::factory()->customer()->create(['phone' => '08123456789']);
    $kategori = Kategori::firstOrCreate(['nama_kategori' => 'Desain Grafis']);

    $jasa = Produk::create([
        'nama_produk' => 'Desain Kemasan',
        'kategori_id' => $kategori->id,
        'type' => 'service',
        'harga' => 120000,
        'stock' => 0,
        'is_active' => true,
    ]);

    $this->actingAs($customer)->post(route('customer.cart.add'), [
        'produk_id' => $jasa->id,
        'quantity' => 1,
    ]);
    $this->actingAs($customer)->post(route('customer.checkout.store'), [
        'customer_name' => $customer->name,
        'customer_phone' => $customer->phone,
        'delivery_method' => 'pickup',
        'payment_method' => 'transfer',
        'proof_image' => fakePngUpload('buram.png'),
        'confirm_design' => '1',
    ]);

    $order = Order::firstOrFail();
    $proof1 = $order->paymentProofs()->firstOrFail();

    $this->actingAs($admin)->post(route('admin.orders.proofs.reject', [$order, $proof1]), [
        'rejection_reason' => 'Foto buram tidak terbaca nominalnya',
    ])->assertRedirect(route('admin.orders.show', $order));

    expect($proof1->fresh()->status)->toBe('rejected')
        ->and($proof1->fresh()->rejection_reason)->toBe('Foto buram tidak terbaca nominalnya');

    // Customer melihat alasan penolakan lalu upload ulang bukti baru
    $this->actingAs($customer)->get(route('customer.orders.show', $order))
        ->assertStatus(200)
        ->assertSee('Foto buram tidak terbaca nominalnya');

    $this->actingAs($customer)->post(route('customer.orders.proof.store', $order), [
        'payment_method' => 'qris',
        'claimed_amount' => 120000,
        'proof_image' => fakePngUpload('jelas.png'),
    ])->assertRedirect(route('customer.orders.show', $order));

    expect($order->paymentProofs()->count())->toBe(2)
        ->and($order->paymentProofs()->where('status', 'pending')->count())->toBe(1);
});

test('admin kontak bank and qris configuration renders on customer checkout page', function () {
    Storage::fake('cloudinary');

    $admin = User::factory()->create(['role' => 'admin']);
    $customer = User::factory()->customer()->create(['phone' => '08123456789']);

    $this->actingAs($admin)->post(route('admin.kontak.save'), [
        'alamat' => 'Jl. Pemuda No. 88 Ungaran',
        'email' => 'cs@oscarmultimedia.test',
        'bank_accounts' => [
            [
                'bank_name' => 'BCA',
                'account_number' => '8877665544',
                'account_holder' => 'Oscar Multimedia Studio',
            ],
            [
                'bank_name' => 'Bank Jateng',
                'account_number' => '3011223344',
                'account_holder' => 'Oscar Multimedia Studio',
            ],
        ],
        'qris_image' => fakePngUpload('qris-toko.png'),
    ])->assertRedirect(route('admin.kontak.index'));

    Cache::forget('site_kontak');
    $kontak = Kontak::firstOrFail();
    expect($kontak->bank_name)->toBe('BCA')
        ->and($kontak->bank_account_number)->toBe('8877665544')
        ->and($kontak->bankAccountsList())->toHaveCount(2)
        ->and($kontak->qris_image_path)->not->toBeNull();

    $kategori = Kategori::firstOrCreate(['nama_kategori' => 'Digital Printing']);
    $produk = Produk::create([
        'nama_produk' => 'Banner Test',
        'kategori_id' => $kategori->id,
        'type' => 'service',
        'harga' => 30000,
        'stock' => 0,
        'is_active' => true,
    ]);

    $this->actingAs($customer)->post(route('customer.cart.add'), [
        'produk_id' => $produk->id,
        'quantity' => 1,
    ]);

    $this->actingAs($customer)->get(route('customer.checkout'))
        ->assertStatus(200)
        ->assertSee('BCA')
        ->assertSee('8877665544')
        ->assertSee('Bank Jateng')
        ->assertSee('3011223344')
        ->assertSee('Oscar Multimedia Studio')
        ->assertSee('Download QRIS');
});

test('admin can configure product options and adaptive modal renders according to needs_design', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $katPrinting = Kategori::firstOrCreate(['nama_kategori' => 'Digital Printing']);
    $katComputer = Kategori::firstOrCreate(['nama_kategori' => 'Computer']);

    $stiker = Produk::create([
        'nama_produk' => 'Cetak Stiker Custom',
        'kategori_id' => $katPrinting->id,
        'type' => 'service',
        'harga' => 20000,
        'stock' => 0,
        'is_active' => true,
        'needs_design' => true,
    ]);

    $mouse = Produk::create([
        'nama_produk' => 'Mouse Office',
        'kategori_id' => $katComputer->id,
        'type' => 'product',
        'sku' => 'MS-OFF-1',
        'harga' => 60000,
        'stock' => 15,
        'is_active' => true,
        'needs_design' => false,
    ]);

    // Halaman edit opsi produk lolos render & invariants .btn-admin-* berikon bi-*
    $optHtml = $this->actingAs($admin)
        ->get(route('admin.produk.options.edit', $stiker))
        ->assertStatus(200)
        ->assertDontSee('&amp;amp;', false)
        ->assertDontSee('return confirm(', false)
        ->getContent();

    if (preg_match_all('/<(button|a)\b[^>]*class="[^"]*\bbtn-admin-(?:primary|secondary|danger(?:-solid)?)\b[^"]*"[^>]*>(.*?)<\/\1>/is', $optHtml, $btnMatches)) {
        foreach ($btnMatches[2] as $innerHtml) {
            expect($innerHtml)->toMatch('/<i\b[^>]*class="[^"]*\bbi-/i');
        }
    }

    // Simpan opsi dinamis untuk stiker
    $this->actingAs($admin)->put(route('admin.produk.options.update', $stiker), [
        'needs_design' => '1',
        'groups' => [
            [
                'name' => 'Bahan',
                'is_required' => '1',
                'values' => [
                    ['label' => 'Vinyl Glossy', 'price_delta' => 0],
                    ['label' => 'Vinyl Transparan', 'price_delta' => 5000],
                ],
            ],
            [
                'name' => 'Laminasi',
                'is_required' => '0',
                'values' => [
                    ['label' => 'Laminasi Doff', 'price_delta' => 3000],
                ],
            ],
        ],
    ])->assertRedirect(route('admin.produk.options.edit', $stiker));

    $stiker->refresh()->load('optionGroups.values');
    expect($stiker->needs_design)->toBeTrue()
        ->and($stiker->optionGroups)->toHaveCount(2);

    // Detail stiker (needs_design=true) -> modal-xl + panel Upload Desain + grup Bahan & Laminasi + desain tombol
    $this->get(route('detail', $stiker))
        ->assertStatus(200)
        ->assertSee('modal-xl', false)
        ->assertSee('Upload Desain')
        ->assertSee('Bahan')
        ->assertSee('Laminasi')
        ->assertSee('Kembali ke Katalog')
        ->assertSee('Konsultasi via WhatsApp')
        ->assertSee('btn-consult-whatsapp', false)
        ->assertDontSee('custom-breadcrumb', false)
        ->assertDontSee('Pesan via WhatsApp');

    // Detail mouse (needs_design=false) -> modal-md tanpa panel Upload Desain
    $this->get(route('detail', $mouse))
        ->assertStatus(200)
        ->assertSee('modal-md', false)
        ->assertDontSee('Upload Desain');
});

test('cart validates required or foreign options and computes authoritative price snapshot across checkout, admin, and receipt', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $customer = User::factory()->customer()->create(['name' => 'Dina Opsi', 'email' => 'dina@example.com', 'phone' => '081234567899']);
    $katPrinting = Kategori::firstOrCreate(['nama_kategori' => 'Digital Printing']);

    $stiker = Produk::create([
        'nama_produk' => 'Stiker Label',
        'kategori_id' => $katPrinting->id,
        'type' => 'service',
        'harga' => 20000,
        'stock' => 0,
        'is_active' => true,
        'needs_design' => true,
    ]);

    $bahanGroup = $stiker->optionGroups()->create(['name' => 'Bahan', 'is_required' => true, 'sort_order' => 0]);
    $bahanGroup->values()->create(['label' => 'Vinyl Standar', 'price_delta' => 0, 'sort_order' => 0]);
    $bahanKhusus = $bahanGroup->values()->create(['label' => 'Vinyl Transparan', 'price_delta' => 5000, 'sort_order' => 1]);

    $laminasiGroup = $stiker->optionGroups()->create(['name' => 'Laminasi', 'is_required' => false, 'sort_order' => 1]);
    $laminasiDoff = $laminasiGroup->values()->create(['label' => 'Laminasi Doff', 'price_delta' => 3000, 'sort_order' => 0]);

    // Produk lain untuk uji injeksi value_id lintas produk
    $bingkai = Produk::create([
        'nama_produk' => 'Cetak Bingkai',
        'kategori_id' => $katPrinting->id,
        'type' => 'service',
        'harga' => 50000,
        'stock' => 0,
        'is_active' => true,
        'needs_design' => true,
    ]);
    $bingkaiGroup = $bingkai->optionGroups()->create(['name' => 'Ukuran', 'is_required' => true, 'sort_order' => 0]);
    $bingkaiVal = $bingkaiGroup->values()->create(['label' => '10R', 'price_delta' => 25000, 'sort_order' => 0]);

    // 1. Opsi wajib tidak dipilih -> ditolak
    $this->actingAs($customer)->post(route('customer.cart.add'), [
        'produk_id' => $stiker->id,
        'quantity' => 2,
    ])->assertSessionHasErrors('options.' . $bahanGroup->id);

    // 2. Menyuntikkan value_id milik produk lain ke group stiker -> ditolak
    $this->actingAs($customer)->post(route('customer.cart.add'), [
        'produk_id' => $stiker->id,
        'quantity' => 2,
        'options' => [
            $bahanGroup->id => $bingkaiVal->id,
        ],
    ])->assertSessionHasErrors('options.' . $bahanGroup->id);

    // 3. Tambah ke keranjang dengan opsi valid: 20000 + 5000 + 3000 = 28000/item * 2 = 56000
    $this->actingAs($customer)->post(route('customer.cart.add'), [
        'produk_id' => $stiker->id,
        'quantity' => 2,
        'notes' => 'Potong kotak',
        'options' => [
            $bahanGroup->id => $bahanKhusus->id,
            $laminasiGroup->id => $laminasiDoff->id,
        ],
    ])->assertRedirect();

    $this->actingAs($customer)->get(route('customer.cart.index'))
        ->assertStatus(200)
        ->assertSee('Bahan: Vinyl Transparan (+Rp 5.000)')
        ->assertSee('Laminasi: Laminasi Doff (+Rp 3.000)')
        ->assertSee('Rp 56.000');

    $this->actingAs($customer)->get(route('customer.checkout'))
        ->assertStatus(200)
        ->assertSee('custom-select.css', false)
        ->assertSee('custom-select.js', false)
        ->assertSee('Bahan: Vinyl Transparan (+Rp 5.000)')
        ->assertSee('Rp 56.000');

    // Checkout wajib konfirmasi desain + upload bukti lunas
    Storage::fake('cloudinary');
    $this->actingAs($customer)->post(route('customer.checkout.store'), [
        'customer_name' => 'Dina Opsi',
        'customer_phone' => '081234567899',
        'delivery_method' => 'pickup',
        'payment_method' => 'transfer',
        'proof_image' => fakePngUpload('bukti-opsi.png'),
    ])->assertSessionHasErrors('confirm_design');

    $this->actingAs($customer)->post(route('customer.checkout.store'), [
        'customer_name' => 'Dina Opsi',
        'customer_phone' => '081234567899',
        'delivery_method' => 'pickup',
        'payment_method' => 'transfer',
        'proof_image' => fakePngUpload('bukti-opsi.png'),
        'confirm_design' => '1',
    ])->assertRedirect();

    $order = Order::with('items')->latest('id')->firstOrFail();
    $orderItem = $order->items->firstOrFail();

    expect($orderItem->unit_price)->toBe(28000)
        ->and($orderItem->subtotal)->toBe(56000)
        ->and($order->total)->toBe(56000)
        ->and($orderItem->selected_options)->toBe([
            ['group' => 'Bahan', 'label' => 'Vinyl Transparan', 'price_delta' => 5000],
            ['group' => 'Laminasi', 'label' => 'Laminasi Doff', 'price_delta' => 3000],
        ]);

    $this->actingAs($customer)->get(route('customer.orders.show', $order))
        ->assertStatus(200)
        ->assertSee('Bahan: Vinyl Transparan (+Rp 5.000)');

    $this->actingAs($admin)->get(route('admin.orders.show', $order))
        ->assertStatus(200)
        ->assertSee('Bahan: Vinyl Transparan (+Rp 5.000)');

    $this->actingAs($admin)->get(route('admin.orders.receipt', $order))
        ->assertStatus(200)
        ->assertSee('Bahan: Vinyl Transparan (+Rp 5.000)');
});

test('selective checkout processes only checked items and preserves unchecked items in cart, including buy_now and guest persistence', function () {
    Storage::fake('cloudinary');

    $customer = User::factory()->customer()->create(['phone' => '08123456789']);
    $katComputer = Kategori::firstOrCreate(['nama_kategori' => 'Computer']);

    $mouse = Produk::create([
        'nama_produk' => 'Mouse A',
        'kategori_id' => $katComputer->id,
        'type' => 'product',
        'sku' => 'MS-A',
        'harga' => 50000,
        'stock' => 10,
        'is_active' => true,
        'needs_design' => false,
    ]);
    $flashdisk = Produk::create([
        'nama_produk' => 'Flashdisk B',
        'kategori_id' => $katComputer->id,
        'type' => 'product',
        'sku' => 'FD-B',
        'harga' => 70000,
        'stock' => 10,
        'is_active' => true,
        'needs_design' => false,
    ]);

    // 1. Guest tambah 2 item, centang hanya item A -> login -> langsung masuk /checkout hanya dengan item A
    $this->post(route('customer.cart.add'), ['produk_id' => $mouse->id, 'quantity' => 1]);
    $this->post(route('customer.cart.add'), ['produk_id' => $flashdisk->id, 'quantity' => 1]);

    $guestCart = session('customer_cart', []);
    $keys = array_keys($guestCart);
    expect($keys)->toHaveCount(2);
    $keyA = $keys[0];
    $keyB = $keys[1];

    // Harus pilih minimal 1 item
    $this->post(route('customer.cart.checkoutSelected'), ['selected_keys' => []])
        ->assertSessionHasErrors('selected_keys');

    $this->post(route('customer.cart.checkoutSelected'), ['selected_keys' => [$keyA]])
        ->assertRedirect(route('customer.checkout'));

    // Guest klik /checkout diarahkan ke /login, setelah login langsung kembali ke /checkout membawa hanya Mouse A
    $this->get(route('customer.checkout'))->assertRedirect(route('login'));
    $this->post('/login', ['email' => $customer->email, 'password' => 'password'])
        ->assertRedirect(route('customer.checkout', absolute: false));

    $this->get(route('customer.checkout'))
        ->assertStatus(200)
        ->assertSee('Mouse A')
        ->assertDontSee('Flashdisk B');

    // Checkout item A -> Flashdisk B tetap utuh di keranjang!
    $this->post(route('customer.checkout.store'), [
        'customer_name' => $customer->name,
        'customer_phone' => $customer->phone,
        'delivery_method' => 'pickup',
        'payment_method' => 'transfer',
        'proof_image' => fakePngUpload('bukti-a.png'),
    ])->assertRedirect();

    $order1 = Order::with('items')->latest('id')->firstOrFail();
    expect($order1->items)->toHaveCount(1)
        ->and($order1->items->first()->product_name)->toBe('Mouse A')
        ->and(session('customer_cart', []))->toHaveCount(1)
        ->and(array_key_first(session('customer_cart', [])))->toBe($keyB);

    // 2. Uji buy_now: dengan Flashdisk B masih di keranjang, buy_now Mouse A hanya checkout Mouse A
    $this->actingAs($customer)->post(route('customer.cart.add'), [
        'produk_id' => $mouse->id,
        'quantity' => 2,
        'action' => 'buy_now',
    ])->assertRedirect(route('customer.checkout'));

    $this->actingAs($customer)->get(route('customer.checkout'))
        ->assertStatus(200)
        ->assertSee('Mouse A')
        ->assertDontSee('Flashdisk B');
});

test('customer can edit cart item options, qty, notes, design link with auto-merge and bulk delete', function () {
    Storage::fake('cloudinary');

    $customer = User::factory()->customer()->create(['phone' => '08123456789']);
    $katPrinting = Kategori::firstOrCreate(['nama_kategori' => 'Digital Printing']);

    $stiker = Produk::create([
        'nama_produk' => 'Stiker Edit Test',
        'kategori_id' => $katPrinting->id,
        'type' => 'service',
        'harga' => 15000,
        'stock' => 0,
        'is_active' => true,
        'needs_design' => true,
    ]);
    $bahanGroup = $stiker->optionGroups()->create(['name' => 'Bahan', 'is_required' => true, 'sort_order' => 0]);
    $vinylBiasa = $bahanGroup->values()->create(['label' => 'Vinyl Biasa', 'price_delta' => 0, 'sort_order' => 0]);
    $vinylHologram = $bahanGroup->values()->create(['label' => 'Vinyl Hologram', 'price_delta' => 5000, 'sort_order' => 1]);

    // Tambah 2 baris berbeda
    $this->actingAs($customer)->post(route('customer.cart.add'), [
        'produk_id' => $stiker->id,
        'quantity' => 1,
        'notes' => 'Potong bulat',
        'design_mode' => 'link',
        'design_link' => 'https://drive.google.com/file/d/sama/view',
        'options' => [$bahanGroup->id => $vinylHologram->id],
    ]);
    $this->actingAs($customer)->post(route('customer.cart.add'), [
        'produk_id' => $stiker->id,
        'quantity' => 2,
        'notes' => 'Potong kotak',
        'design_mode' => 'link',
        'design_link' => 'https://drive.google.com/file/d/lama/view',
        'options' => [$bahanGroup->id => $vinylBiasa->id],
    ]);

    $cart = session('customer_cart', []);
    $keys = array_keys($cart);
    expect($keys)->toHaveCount(2);
    $key1 = $keys[0];
    $key2 = $keys[1];

    // Edit baris kedua agar sama persis dengan baris pertama -> harus auto-merge menjadi 1 baris qty 3 (harga satuan 20.000)
    $this->actingAs($customer)->put(route('customer.cart.edit', $key2), [
        'quantity' => 2,
        'notes' => 'Potong bulat',
        'design_mode' => 'link',
        'design_link' => 'https://drive.google.com/file/d/sama/view',
        'options' => [$bahanGroup->id => $vinylHologram->id],
    ])->assertRedirect(route('customer.cart.index'));

    $updatedCart = session('customer_cart', []);
    expect($updatedCart)->toHaveCount(1)
        ->and($updatedCart[$key1]['quantity'])->toBe(3);

    $this->actingAs($customer)->get(route('customer.cart.index'))
        ->assertStatus(200)
        ->assertSee('Rp 60.000');

    // Hapus terpilih
    $this->actingAs($customer)->post(route('customer.cart.removeSelected'), [
        'selected_keys' => [$key1],
    ])->assertRedirect(route('customer.cart.index'));

    expect(session('customer_cart', []))->toBeEmpty();
});

test('multi-variant physical product enforces aggregate stock guard across selected items', function () {
    Storage::fake('cloudinary');

    $customer = User::factory()->customer()->create(['phone' => '08123456789']);
    $katComputer = Kategori::firstOrCreate(['nama_kategori' => 'Computer']);

    $kertas = Produk::create([
        'nama_produk' => 'Kertas Foto Stok 5',
        'kategori_id' => $katComputer->id,
        'type' => 'product',
        'sku' => 'KRT-STK-5',
        'harga' => 30000,
        'stock' => 5,
        'is_active' => true,
        'needs_design' => false,
    ]);
    $packGroup = $kertas->optionGroups()->create(['name' => 'Kemasan', 'is_required' => true, 'sort_order' => 0]);
    $glossy = $packGroup->values()->create(['label' => 'Glossy', 'price_delta' => 0, 'sort_order' => 0]);
    $silky = $packGroup->values()->create(['label' => 'Silky', 'price_delta' => 5000, 'sort_order' => 1]);

    // Tambah varian Glossy (3 pcs) dan varian Silky (3 pcs) -> total 6 pcs sementara stok hanya 5
    $this->actingAs($customer)->post(route('customer.cart.add'), [
        'produk_id' => $kertas->id,
        'quantity' => 3,
        'options' => [$packGroup->id => $glossy->id],
    ]);
    $this->actingAs($customer)->post(route('customer.cart.add'), [
        'produk_id' => $kertas->id,
        'quantity' => 3,
        'options' => [$packGroup->id => $silky->id],
    ]);

    $cart = session('customer_cart', []);
    $keys = array_keys($cart);
    expect($keys)->toHaveCount(2);

    // Peringatan gabungan tampil di keranjang
    $this->actingAs($customer)->get(route('customer.cart.index'))
        ->assertStatus(200)
        ->assertSee('Gabungan beberapa varian produk ini melebihi stok tersedia');

    // Checkout kedua varian sekaligus -> ditolak aggregate stock guard
    $this->actingAs($customer)->post(route('customer.cart.checkoutSelected'), [
        'selected_keys' => $keys,
    ])->assertRedirect(route('customer.cart.index'))
        ->assertSessionHasErrors('cart');

    // Pilih hanya 1 varian (3 pcs <= 5 stok) -> lolos ke checkout dan sukses buat pesanan
    $this->actingAs($customer)->post(route('customer.cart.checkoutSelected'), [
        'selected_keys' => [$keys[0]],
    ])->assertRedirect(route('customer.checkout'));

    $this->actingAs($customer)->post(route('customer.checkout.store'), [
        'customer_name' => $customer->name,
        'customer_phone' => $customer->phone,
        'delivery_method' => 'pickup',
        'payment_method' => 'qris',
        'proof_image' => fakePngUpload('bukti-kertas.png'),
    ])->assertRedirect();

    expect(Order::latest('id')->firstOrFail()->total)->toBe(90000)
        ->and(session('customer_cart', []))->toHaveCount(1);
});

test('invoice email renders official receipt layout with store profile, stamps, options, and payment history', function () {
    $customer = User::factory()->customer()->create(['name' => 'Rani Invoice', 'phone' => '081234567890']);

    \App\Models\Profile::updateOrCreate(['id' => 1], [
        'judul' => 'Oscar Multimedia - Mau Cetak Apa Saja Bisa',
        'konten' => 'Profil toko',
        'logo' => 'logo/oscar-invoice-test.png',
    ]);
    \App\Models\Kontak::updateOrCreate(['id' => 1], [
        'alamat' => 'Jl. Majapahit No. 123',
        'email' => 'toko@oscarmultimedia.id',
        'telepon' => '081234567890',
    ]);

    $order = Order::create([
        'order_number' => 'ORD-EMAIL-001',
        'customer_id' => $customer->id,
        'channel' => 'website',
        'customer_name' => $customer->name,
        'customer_phone' => $customer->phone,
        'customer_email' => $customer->email,
        'delivery_method' => 'delivery',
        'shipping_address' => 'Jl. Pandanaran No. 45',
        'status' => 'new',
        'payment_status' => 'unpaid',
        'subtotal' => 60000,
        'discount' => 5000,
        'shipping_cost' => 10000,
        'total' => 65000,
        'paid_amount' => 0,
        'notes' => 'Mohon dipacking rapi',
    ]);

    $order->items()->create([
        'item_type' => 'service',
        'product_name' => 'Cetak Stiker Vinyl',
        'unit_price' => 30000,
        'quantity' => 2,
        'subtotal' => 60000,
        'selected_options' => [
            ['group' => 'Laminasi', 'label' => 'Doff', 'price_delta' => 5000],
        ],
        'notes' => 'Potong bulat',
    ]);

    $createdHtml = (new \App\Mail\OrderInvoiceMail($order, 'created'))->render();

    expect($createdHtml)
        ->toContain('Nota Transaksi')
        ->toContain('ORD-EMAIL-001')
        ->toContain('logo/oscar-invoice-test.png')
        ->toContain('Jl. Majapahit No. 123')
        ->toContain('BELUM BAYAR')
        ->toContain('Item &amp; Keterangan')
        ->toContain('Harga')
        ->toContain('Qty')
        ->toContain('Subtotal')
        ->toContain('Laminasi: Doff (+Rp 5.000)')
        ->toContain('Mohon dipacking rapi')
        ->toContain('Belum ada pembayaran yang tercatat.')
        ->toContain('Diskon')
        ->toContain('Ongkos Kirim')
        ->toContain('Lihat Status &amp; Detail Pesanan');

    $order->payments()->create([
        'type' => 'full',
        'method' => 'qris',
        'amount' => 65000,
        'paid_at' => now(),
    ]);
    $order->update([
        'payment_status' => 'paid',
        'paid_amount' => 65000,
    ]);

    $approvedHtml = (new \App\Mail\OrderInvoiceMail($order->fresh(), 'payment_approved'))->render();

    expect($approvedHtml)
        ->toContain('LUNAS')
        ->toContain('(QRIS)')
        ->toContain('(Lunas)')
        ->toContain('telah diverifikasi dan disetujui tim kami');
});

test('admin can resend order invoice email via dropdown action and handles missing email or customer 403', function () {
    \Illuminate\Support\Facades\Mail::fake();

    $admin = User::factory()->create(['role' => 'admin']);
    $customer = User::factory()->customer()->create([
        'name' => 'Bima Pelanggan',
        'email' => 'bima@example.com',
        'phone' => '081234567891',
    ]);

    $order = Order::create([
        'order_number' => 'ORD-RESEND-001',
        'customer_id' => $customer->id,
        'channel' => 'website',
        'customer_name' => $customer->name,
        'customer_phone' => $customer->phone,
        'customer_email' => $customer->email,
        'delivery_method' => 'pickup',
        'status' => 'ready',
        'payment_status' => 'unpaid',
        'subtotal' => 50000,
        'total' => 50000,
        'paid_amount' => 0,
    ]);

    // Halaman detail merender Kabari Siap, dropdown Kirim Nota, dan Cetak Nota
    $this->actingAs($admin)
        ->get(route('admin.orders.show', $order))
        ->assertStatus(200)
        ->assertSee('Kabari Siap')
        ->assertSee('Kirim Nota')
        ->assertSee('Kirim ke Email')
        ->assertSee('Kirim ke WhatsApp')
        ->assertSee('Salin Teks Nota')
        ->assertSee('Cetak Nota');

    // Customer diblokir 403
    $this->actingAs($customer)
        ->post(route('admin.orders.send-invoice-email', $order))
        ->assertStatus(403);

    // Admin kirim nota saat belum lunas -> mailType created
    $this->actingAs($admin)
        ->post(route('admin.orders.send-invoice-email', $order))
        ->assertRedirect(route('admin.orders.show', $order))
        ->assertSessionHas('success');

    \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\OrderInvoiceMail::class, function ($mail) use ($order) {
        return $mail->hasTo('bima@example.com')
            && $mail->order->is($order)
            && $mail->mailType === 'created';
    });

    // Saat sudah lunas -> mailType payment_approved
    $order->update(['payment_status' => 'paid', 'paid_amount' => 50000]);

    $this->actingAs($admin)
        ->post(route('admin.orders.send-invoice-email', $order))
        ->assertRedirect(route('admin.orders.show', $order))
        ->assertSessionHas('success');

    \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\OrderInvoiceMail::class, function ($mail) use ($order) {
        return $mail->hasTo('bima@example.com')
            && $mail->order->is($order)
            && $mail->mailType === 'payment_approved';
    });

    // Order tanpa email mengembalikan flash error dan tidak mengirim email baru
    $orderNoEmail = Order::create([
        'order_number' => 'ORD-NOEMAIL-002',
        'channel' => 'walk_in',
        'customer_name' => 'Tamu Walk In',
        'customer_phone' => '081234567892',
        'customer_email' => null,
        'delivery_method' => 'pickup',
        'status' => 'new',
        'payment_status' => 'unpaid',
        'subtotal' => 25000,
        'total' => 25000,
        'paid_amount' => 0,
    ]);

    $this->actingAs($admin)
        ->post(route('admin.orders.send-invoice-email', $orderNoEmail))
        ->assertRedirect(route('admin.orders.show', $orderNoEmail))
        ->assertSessionHas('error');

    \Illuminate\Support\Facades\Mail::assertSentCount(2);
});

test('checkout and proof reupload notify admin emails and wablas whatsapp safely', function () {
    Storage::fake('cloudinary');
    Mail::fake();

    $admin1 = User::factory()->create(['role' => 'admin', 'email' => 'Owner@OscarMultimedia.id']);
    $admin2 = User::factory()->create(['role' => 'admin', 'email' => 'kasir@oscarmultimedia.id']);
    $customer = User::factory()->customer()->create(['name' => 'Siti Pembeli', 'email' => 'siti@example.com', 'phone' => '081234567890']);

    \App\Models\Profile::updateOrCreate(['id' => 1], [
        'judul' => 'Oscar Multimedia - Mau Cetak Apa Saja Bisa',
        'konten' => 'Profil toko',
        'logo' => 'logo/oscar-notif.png',
    ]);
    \App\Models\Kontak::updateOrCreate(['id' => 1], [
        'alamat' => 'Jl. Pemuda No. 88',
        'email' => 'owner@oscarmultimedia.id',
        'whatsapp_link' => 'https://wa.me/628112890087',
    ]);

    $katPrinting = Kategori::firstOrCreate(['nama_kategori' => 'Digital Printing']);
    $spanduk = Produk::create([
        'nama_produk' => 'Spanduk Banner',
        'kategori_id' => $katPrinting->id,
        'type' => 'service',
        'harga' => 40000,
        'stock' => 0,
        'is_active' => true,
        'needs_design' => true,
    ]);
    $finGroup = $spanduk->optionGroups()->create(['name' => 'Finishing', 'is_required' => true, 'sort_order' => 0]);
    $mataAyam = $finGroup->values()->create(['label' => 'Mata Ayam', 'price_delta' => 5000, 'sort_order' => 0]);

    // 1. Jika Wablas token kosong -> tidak ada HTTP keluar, checkout & email notif tetap sukses
    config([
        'services.wablas.base_url' => '',
        'services.wablas.token' => '',
        'services.wablas.secret_key' => '',
        'services.wablas.admin_target' => '',
    ]);
    \Illuminate\Support\Facades\Http::fake();

    $this->actingAs($customer)->post(route('customer.cart.add'), [
        'produk_id' => $spanduk->id,
        'quantity' => 2,
        'design_link' => 'https://drive.google.com/file/d/abc123',
        'options' => [$finGroup->id => $mataAyam->id],
    ])->assertRedirect();

    $this->actingAs($customer)->post(route('customer.checkout.store'), [
        'customer_name' => 'Siti Pembeli',
        'customer_phone' => '081234567890',
        'delivery_method' => 'pickup',
        'payment_method' => 'transfer',
        'proof_image' => fakePngUpload('bukti-siti.png'),
        'confirm_design' => '1',
    ])->assertRedirect();

    \Illuminate\Support\Facades\Http::assertNothingSent();

    $order = Order::with(['items', 'paymentProofs'])->latest('id')->firstOrFail();

    Mail::assertSent(OrderInvoiceMail::class, fn ($m) => $m->hasTo('siti@example.com') && $m->mailType === 'created');
    Mail::assertSent(\App\Mail\AdminOrderNotificationMail::class, function ($mail) use ($order) {
        return $mail->event === 'new_order'
            && $mail->order->is($order)
            && $mail->hasTo('owner@oscarmultimedia.id')
            && $mail->hasTo('kasir@oscarmultimedia.id');
    });

    // Pastikan email terdeduplikasi (owner@oscarmultimedia.id muncul 1x walau ada di admin & kontak)
    expect(\App\Mail\AdminOrderNotificationMail::resolveRecipients())
        ->toBe(['owner@oscarmultimedia.id', 'kasir@oscarmultimedia.id']);

    // Render HTML notifikasi admin memuat semua elemen utama
    $notifHtml = (new \App\Mail\AdminOrderNotificationMail($order, 'new_order'))->render();
    expect($notifHtml)
        ->toContain('MENUNGGU VERIFIKASI')
        ->toContain($order->order_number)
        ->toContain('Siti Pembeli')
        ->toContain('Spanduk Banner')
        ->toContain('Finishing: Mata Ayam (+Rp 5.000)')
        ->toContain('Lihat Foto Bukti Bayar')
        ->toContain(route('admin.orders.show', $order));

    // 2. Uji Wablas aktif (memakai fallback nomor dari Kontak::whatsapp_link) + reupload bukti bayar
    $proof = $order->paymentProofs->firstOrFail();
    $this->actingAs($admin1)->post(route('admin.orders.proofs.reject', [$order, $proof]), [
        'rejection_reason' => 'Foto buram',
    ])->assertRedirect();

    config([
        'services.wablas.base_url' => 'https://sby.wablas.com/',
        'services.wablas.token' => 'tok123',
        'services.wablas.secret_key' => 'sec456',
        'services.wablas.admin_target' => '',
    ]);
    \Illuminate\Support\Facades\Http::fake([
        'https://sby.wablas.com/api/send-message' => \Illuminate\Support\Facades\Http::response(['status' => true], 200),
    ]);

    $this->actingAs($customer)->post(route('customer.orders.proof.store', $order), [
        'payment_method' => 'qris',
        'proof_image' => fakePngUpload('bukti-ulang.png'),
    ])->assertRedirect();

    Mail::assertSent(\App\Mail\AdminOrderNotificationMail::class, fn ($m) => $m->event === 'proof_reuploaded' && $m->order->is($order));

    \Illuminate\Support\Facades\Http::assertSent(function (\Illuminate\Http\Client\Request $req) use ($order) {
        return $req->url() === 'https://sby.wablas.com/api/send-message'
            && $req->hasHeader('Authorization', 'tok123.sec456')
            && $req['phone'] === '628112890087'
            && str_contains((string) $req['message'], 'BUKTI BAYAR BARU DIUNGGAH')
            && str_contains((string) $req['message'], $order->order_number)
            && str_contains((string) $req['message'], route('admin.orders.show', $order));
    });
});
