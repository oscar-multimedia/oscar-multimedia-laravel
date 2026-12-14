<?php

use App\Models\Kategori;
use App\Models\Kontak;
use App\Models\Order;
use App\Models\Produk;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

function shippingFakePng(string $name = 'bukti.png'): UploadedFile
{
    $png = base64_decode(
        'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='
    );

    return UploadedFile::fake()->createWithContent($name, $png);
}

test('admin can manage shipping settings without overwriting kontak bank or qris and rejects invalid inputs', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $customer = User::factory()->customer()->create();

    Kontak::updateOrCreate(['id' => 1], [
        'alamat' => 'Jl. Majapahit No. 10',
        'email' => 'toko@oscar.test',
        'bank_name' => 'BCA',
        'bank_account_number' => '1234567890',
        'bank_account_holder' => 'Oscar Multimedia',
        'qris_image_path' => 'qris/existing.png',
    ]);

    $this->actingAs($customer)
        ->get(route('admin.shipping.index'))
        ->assertStatus(403);

    $this->actingAs($customer)
        ->post(route('admin.shipping.save'), ['shipping_flat_rate' => 15000])
        ->assertStatus(403);

    $this->actingAs($admin)
        ->get(route('admin.shipping.index'))
        ->assertStatus(200)
        ->assertSee('Pengaturan Ongkos Kirim');

    // Validasi nilai negatif dan overflow ditolak dengan pesan Bahasa Indonesia
    $this->actingAs($admin)
        ->post(route('admin.shipping.save'), [
            'shipping_flat_rate' => -5000,
            'free_shipping_min_subtotal' => 2000000000,
            'shipping_zones' => [
                ['name' => '', 'cost' => 10000],
            ],
        ])
        ->assertSessionHasErrors([
            'shipping_flat_rate',
            'free_shipping_min_subtotal',
            'shipping_zones.0.name',
        ]);

    // Simpan pengaturan flat, gratis ongkir, dan zona tanpa menimpa data rekening / QRIS
    $this->actingAs($admin)
        ->post(route('admin.shipping.save'), [
            'shipping_flat_rate' => 15000,
            'free_shipping_min_subtotal' => 250000,
            'shipping_zones' => [
                ['name' => 'Dalam Kota Semarang', 'cost' => 12000],
                ['name' => 'Ungaran dan Sekitarnya', 'cost' => 25000],
            ],
        ])
        ->assertRedirect(route('admin.shipping.index'))
        ->assertSessionHas('success');

    $kontak = Kontak::firstOrFail();
    expect($kontak->shipping_flat_rate)->toBe(15000)
        ->and($kontak->free_shipping_min_subtotal)->toBe(250000)
        ->and($kontak->shippingZonesList())->toBe([
            ['name' => 'Dalam Kota Semarang', 'cost' => 12000],
            ['name' => 'Ungaran dan Sekitarnya', 'cost' => 25000],
        ])
        ->and($kontak->bank_name)->toBe('BCA')
        ->and($kontak->bank_account_number)->toBe('1234567890')
        ->and($kontak->qris_image_path)->toBe('qris/existing.png');

    // Admin POS Input Pesanan memuat preset ongkir flat, min gratis ongkir, dan daftar zona
    $this->actingAs($admin)
        ->get(route('admin.orders.create'))
        ->assertStatus(200)
        ->assertSee('shippingZonePresetSelect', false)
        ->assertSee('Dalam Kota Semarang (Rp 12.000)')
        ->assertSee('Ungaran dan Sekitarnya (Rp 25.000)')
        ->assertSee('Tarif Flat (Rp 15.000)')
        ->assertSee('Tarif Khusus (Input Manual)');
});

test('checkout applies pickup zero, flat shipping, free threshold, and rejects client shipping tampering', function () {
    Storage::fake('cloudinary');
    Mail::fake();

    $customer = User::factory()->customer()->create(['name' => 'Andi Ongkir', 'phone' => '081234567890']);
    $kat = Kategori::firstOrCreate(['nama_kategori' => 'Computer']);
    $item = Produk::create([
        'nama_produk' => 'Flashdisk 32GB',
        'kategori_id' => $kat->id,
        'type' => 'product',
        'sku' => 'FD-SHIP-1',
        'harga' => 100000,
        'stock' => 20,
        'is_active' => true,
        'needs_design' => false,
    ]);

    Kontak::updateOrCreate(['id' => 1], [
        'alamat' => 'Jl. Majapahit No. 10',
        'email' => 'toko@oscar.test',
        'shipping_flat_rate' => 15000,
        'free_shipping_min_subtotal' => 250000,
        'shipping_zones' => null,
    ]);

    // 1. Pickup -> shipping_cost = 0
    $this->actingAs($customer)->post(route('customer.cart.add'), [
        'produk_id' => $item->id,
        'quantity' => 1,
    ])->assertRedirect();

    $this->actingAs($customer)->get(route('customer.checkout'))
        ->assertStatus(200)
        ->assertSee('Ongkir Rp 15.000')
        ->assertSee('Ongkos Kirim');

    $this->actingAs($customer)->post(route('customer.checkout.store'), [
        'customer_name' => $customer->name,
        'customer_phone' => $customer->phone,
        'delivery_method' => 'pickup',
        'payment_method' => 'transfer',
        'proof_image' => shippingFakePng('bukti-1.png'),
        'shipping_cost' => 999,
    ])->assertRedirect();

    $pickupOrder = Order::with('paymentProofs')->latest('id')->firstOrFail();
    expect($pickupOrder->shipping_cost)->toBe(0)
        ->and($pickupOrder->subtotal)->toBe(100000)
        ->and($pickupOrder->total)->toBe(100000)
        ->and($pickupOrder->paymentProofs->firstOrFail()->claimed_amount)->toBe(100000);

    // 2. Delivery di bawah threshold gratis ongkir -> flat Rp 15.000 otoritatif (abaikan tampering)
    $this->actingAs($customer)->post(route('customer.cart.add'), [
        'produk_id' => $item->id,
        'quantity' => 2,
    ])->assertRedirect();

    $this->actingAs($customer)->post(route('customer.checkout.store'), [
        'customer_name' => $customer->name,
        'customer_phone' => $customer->phone,
        'delivery_method' => 'delivery',
        'shipping_address' => 'Jl. Pandanaran No. 50',
        'payment_method' => 'qris',
        'proof_image' => shippingFakePng('bukti-2.png'),
        'shipping_cost' => 0,
        'total' => 200000,
    ])->assertRedirect();

    $flatOrder = Order::with('paymentProofs')->latest('id')->firstOrFail();
    expect($flatOrder->shipping_cost)->toBe(15000)
        ->and($flatOrder->subtotal)->toBe(200000)
        ->and($flatOrder->total)->toBe(215000)
        ->and($flatOrder->paymentProofs->firstOrFail()->claimed_amount)->toBe(215000);

    // 3. Delivery memenuhi minimal gratis ongkir (300.000 >= 250.000) -> shipping_cost = 0
    $this->actingAs($customer)->post(route('customer.cart.add'), [
        'produk_id' => $item->id,
        'quantity' => 3,
    ])->assertRedirect();

    $this->actingAs($customer)->get(route('customer.checkout'))
        ->assertStatus(200)
        ->assertSee('Gratis Ongkir');

    $this->actingAs($customer)->post(route('customer.checkout.store'), [
        'customer_name' => $customer->name,
        'customer_phone' => $customer->phone,
        'delivery_method' => 'delivery',
        'shipping_address' => 'Jl. Pandanaran No. 50',
        'payment_method' => 'transfer',
        'proof_image' => shippingFakePng('bukti-3.png'),
    ])->assertRedirect();

    $freeOrder = Order::with('paymentProofs')->latest('id')->firstOrFail();
    expect($freeOrder->shipping_cost)->toBe(0)
        ->and($freeOrder->subtotal)->toBe(300000)
        ->and($freeOrder->total)->toBe(300000)
        ->and($freeOrder->paymentProofs->firstOrFail()->claimed_amount)->toBe(300000);
});

test('checkout requires valid shipping zone when zones configured and applies selected zone rate', function () {
    Storage::fake('cloudinary');
    Mail::fake();

    $customer = User::factory()->customer()->create(['name' => 'Rika Zona', 'phone' => '081234567895']);
    $kat = Kategori::firstOrCreate(['nama_kategori' => 'Digital Printing']);
    $banner = Produk::create([
        'nama_produk' => 'Cetak Poster A2',
        'kategori_id' => $kat->id,
        'type' => 'service',
        'harga' => 50000,
        'stock' => 0,
        'is_active' => true,
        'needs_design' => false,
    ]);

    Kontak::updateOrCreate(['id' => 1], [
        'alamat' => 'Jl. Majapahit No. 10',
        'email' => 'toko@oscar.test',
        'shipping_flat_rate' => 10000,
        'free_shipping_min_subtotal' => null,
        'shipping_zones' => [
            ['name' => 'Semarang Tengah', 'cost' => 12000],
            ['name' => 'Ungaran Barat', 'cost' => 28000],
        ],
    ]);

    $this->actingAs($customer)->post(route('customer.cart.add'), [
        'produk_id' => $banner->id,
        'quantity' => 1,
    ])->assertRedirect();

    $this->actingAs($customer)->get(route('customer.checkout'))
        ->assertStatus(200)
        ->assertSee('Area / Kurir Pengiriman')
        ->assertSee('Semarang Tengah (Rp 12.000)')
        ->assertSee('Ungaran Barat (Rp 28.000)');

    // Delivery tanpa memilih zona atau indeks zona palsu -> ditolak
    $this->actingAs($customer)->post(route('customer.checkout.store'), [
        'customer_name' => $customer->name,
        'customer_phone' => $customer->phone,
        'delivery_method' => 'delivery',
        'shipping_address' => 'Jl. Ahmad Yani No. 7',
        'payment_method' => 'transfer',
        'proof_image' => shippingFakePng('bukti-z1.png'),
    ])->assertSessionHasErrors('shipping_zone');

    $this->actingAs($customer)->post(route('customer.checkout.store'), [
        'customer_name' => $customer->name,
        'customer_phone' => $customer->phone,
        'delivery_method' => 'delivery',
        'shipping_zone' => 99,
        'shipping_address' => 'Jl. Ahmad Yani No. 7',
        'payment_method' => 'transfer',
        'proof_image' => shippingFakePng('bukti-z2.png'),
    ])->assertSessionHasErrors('shipping_zone');

    // Pilih zona index 1 (Ungaran Barat Rp 28.000) -> sukses
    $this->actingAs($customer)->post(route('customer.checkout.store'), [
        'customer_name' => $customer->name,
        'customer_phone' => $customer->phone,
        'delivery_method' => 'delivery',
        'shipping_zone' => 1,
        'shipping_address' => 'Jl. Ahmad Yani No. 7',
        'payment_method' => 'qris',
        'proof_image' => shippingFakePng('bukti-z3.png'),
    ])->assertRedirect();

    $order = Order::with('paymentProofs')->latest('id')->firstOrFail();
    expect($order->shipping_cost)->toBe(28000)
        ->and($order->subtotal)->toBe(50000)
        ->and($order->total)->toBe(78000)
        ->and($order->shipping_address)->toBe('[Area Ungaran Barat] Jl. Ahmad Yani No. 7')
        ->and($order->paymentProofs->firstOrFail()->claimed_amount)->toBe(78000);
});
