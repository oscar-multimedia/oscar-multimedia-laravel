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
        ->post(route('admin.shipping.save'), ['free_shipping_min_subtotal' => 150000])
        ->assertStatus(403);

    $this->actingAs($admin)
        ->get(route('admin.shipping.index'))
        ->assertStatus(200)
        ->assertSee('Pengaturan Ongkos Kirim')
        ->assertSee('Daftar Area & Tarif Pengiriman')
        ->assertDontSee('shipping_flat_rate', false);

    // Validasi nilai negatif dan overflow ditolak dengan pesan Bahasa Indonesia
    $this->actingAs($admin)
        ->post(route('admin.shipping.save'), [
            'free_shipping_min_subtotal' => 2000000000,
            'shipping_zones' => [
                ['name' => '', 'cost' => 10000],
                ['name' => 'Semarang Barat', 'cost' => -5000],
            ],
        ])
        ->assertSessionHasErrors([
            'free_shipping_min_subtotal',
            'shipping_zones.0.name',
            'shipping_zones.1.cost',
        ]);

    // Simpan pengaturan area dan gratis ongkir tanpa menimpa data rekening / QRIS
    $this->actingAs($admin)
        ->post(route('admin.shipping.save'), [
            'free_shipping_min_subtotal' => 250000,
            'shipping_zones' => [
                ['name' => 'Dalam Kota Semarang', 'cost' => 12000],
                ['name' => 'Ungaran dan Sekitarnya', 'cost' => 25000],
            ],
        ])
        ->assertRedirect(route('admin.shipping.index'))
        ->assertSessionHas('success');

    $kontak = Kontak::firstOrFail();
    expect($kontak->shipping_flat_rate)->toBe(0)
        ->and($kontak->free_shipping_min_subtotal)->toBe(250000)
        ->and($kontak->shippingZonesList())->toBe([
            ['name' => 'Dalam Kota Semarang', 'cost' => 12000],
            ['name' => 'Ungaran dan Sekitarnya', 'cost' => 25000],
        ])
        ->and($kontak->bank_name)->toBe('BCA')
        ->and($kontak->bank_account_number)->toBe('1234567890')
        ->and($kontak->qris_image_path)->toBe('qris/existing.png');

    // Admin POS Input Pesanan hanya memuat daftar area + Tarif Khusus (Input Manual), tanpa Tarif Flat
    $this->actingAs($admin)
        ->get(route('admin.orders.create'))
        ->assertStatus(200)
        ->assertSee('shippingZonePresetSelect', false)
        ->assertSee('Dalam Kota Semarang (Rp 12.000)')
        ->assertSee('Ungaran dan Sekitarnya (Rp 25.000)')
        ->assertSee('Tarif Khusus (Input Manual)')
        ->assertDontSee('Tarif Flat');
});

test('checkout applies pickup zero, zero shipping when no zones configured, and rejects client shipping tampering', function () {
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
        'shipping_flat_rate' => 0,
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
        ->assertSee('Gratis kirim ke alamat Anda')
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

    // 2. Delivery saat daftar area kosong -> shipping_cost = 0 otoritatif (abaikan tampering)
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
        'shipping_cost' => 25000,
        'total' => 225000,
    ])->assertRedirect();

    $zeroZoneOrder = Order::with('paymentProofs')->latest('id')->firstOrFail();
    expect($zeroZoneOrder->shipping_cost)->toBe(0)
        ->and($zeroZoneOrder->subtotal)->toBe(200000)
        ->and($zeroZoneOrder->total)->toBe(200000)
        ->and($zeroZoneOrder->paymentProofs->firstOrFail()->claimed_amount)->toBe(200000);
});

test('checkout requires valid shipping zone when zones configured, applies selected zone rate, and honors free threshold', function () {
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
        'shipping_flat_rate' => 0,
        'free_shipping_min_subtotal' => 200000,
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
        ->assertSee('Mulai Rp 12.000')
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

    // Pilih zona index 1 (Ungaran Barat Rp 28.000) di bawah min gratis -> sukses dengan ongkir 28.000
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

    // Delivery memenuhi minimal gratis ongkir (200.000 >= 200.000) -> tetap pilih zona, namun shipping_cost = 0
    $this->actingAs($customer)->post(route('customer.cart.add'), [
        'produk_id' => $banner->id,
        'quantity' => 4,
    ])->assertRedirect();

    $this->actingAs($customer)->get(route('customer.checkout'))
        ->assertStatus(200)
        ->assertSee('Gratis Ongkir');

    $this->actingAs($customer)->post(route('customer.checkout.store'), [
        'customer_name' => $customer->name,
        'customer_phone' => $customer->phone,
        'delivery_method' => 'delivery',
        'shipping_zone' => 1,
        'shipping_address' => 'Jl. Ahmad Yani No. 7',
        'payment_method' => 'transfer',
        'proof_image' => shippingFakePng('bukti-z4.png'),
    ])->assertRedirect();

    $freeZoneOrder = Order::with('paymentProofs')->latest('id')->firstOrFail();
    expect($freeZoneOrder->shipping_cost)->toBe(0)
        ->and($freeZoneOrder->subtotal)->toBe(200000)
        ->and($freeZoneOrder->total)->toBe(200000)
        ->and($freeZoneOrder->shipping_address)->toBe('[Area Ungaran Barat] Jl. Ahmad Yani No. 7')
        ->and($freeZoneOrder->paymentProofs->firstOrFail()->claimed_amount)->toBe(200000);
});
