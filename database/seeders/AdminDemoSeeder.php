<?php

namespace Database\Seeders;

use App\Models\Kategori;
use App\Models\Kontak;
use App\Models\Order;
use App\Models\OrderPayment;
use App\Models\Popup;
use App\Models\Produk;
use App\Models\Profile;
use App\Models\StockMovement;
use App\Models\StockOpname;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

class AdminDemoSeeder extends Seeder
{
    /**
     * Seed data demo operasional admin (idempoten).
     * Jalankan: php artisan db:seed --class=AdminDemoSeeder
     */
    public function run(): void
    {
        $this->call(AdminUserSeeder::class);

        $admin = User::where('role', 'admin')->first();
        if (!$admin) {
            $admin = User::updateOrCreate(
                ['email' => 'admin.demo@oscarmultimedia.test'],
                [
                    'name' => 'Admin Demo Oscar',
                    'password' => Hash::make('password'),
                    'role' => 'admin',
                    'phone' => '08112890087',
                    'email_verified_at' => now(),
                ]
            );
        }

        User::updateOrCreate(
            ['email' => 'kasir@oscarmultimedia.test'],
            [
                'name' => 'Kasir Toko',
                'password' => Hash::make('password'),
                'role' => 'staff',
                'phone' => '081222333444',
                'email_verified_at' => now(),
            ]
        );

        Profile::updateOrCreate(
            ['id' => 1],
            [
                'judul' => 'Oscar Multimedia - Mau Cetak Apa Saja Bisa',
                'konten' => "Oscar Multimedia melayani percetakan digital printing, pembuatan desain grafis & logo usaha, custom merchandise, serta servis dan penjualan aksesoris komputer.",
                'logo' => null,
            ]
        );

        Kontak::updateOrCreate(
            ['id' => 1],
            [
                'alamat' => 'Jl. Pemuda No. 88, Kota Semarang',
                'email' => 'cs@oscarmultimedia.test',
                'maps_link' => 'https://maps.google.com/?q=-6.9825,110.4091',
                'whatsapp_link' => 'https://wa.me/628112890087',
                'bank_name' => 'BCA',
                'bank_account_number' => '0098765432',
                'bank_account_holder' => 'Oscar Multimedia',
                'bank_accounts' => [
                    [
                        'bank_name' => 'BCA',
                        'account_number' => '0098765432',
                        'account_holder' => 'Oscar Multimedia',
                    ],
                    [
                        'bank_name' => 'Bank Jateng',
                        'account_number' => '3011223344',
                        'account_holder' => 'Oscar Multimedia',
                    ],
                ],
                'qris_image_path' => 'https://placehold.co/320x320/faf7f2/1e1b16.png?text=QRIS+DEMO%0AOscar+Multimedia',
            ]
        );

        Popup::firstOrCreate(
            ['image_path' => 'https://placehold.co/600x600/e8b535/1a1a1a.png?text=Promo+Oscar+Multimedia'],
            ['is_active' => false]
        );

        $katDesain = Kategori::firstOrCreate(['nama_kategori' => 'Desain']);
        $katPrinting = Kategori::firstOrCreate(['nama_kategori' => 'Digital Printing']);
        $katComputer = Kategori::firstOrCreate(['nama_kategori' => 'Computer']);

        $specs = [
            ['nama_produk' => 'Jasa Desain Logo UMKM', 'kategori_id' => $katDesain->id, 'type' => 'service', 'sku' => null, 'harga' => 150000, 'cost_price' => 0, 'stock' => 0, 'min_stock' => 0, 'deskripsi' => "- 2 konsep awal\n- Revisi 3x\n- File master CDR/PDF/PNG", 'foto' => 'https://placehold.co/800x600/fef3c7/1e293b.png?text=Desain+Logo'],
            ['nama_produk' => 'Desain Kemasan Produk', 'kategori_id' => $katDesain->id, 'type' => 'service', 'sku' => null, 'harga' => 100000, 'cost_price' => 0, 'stock' => 0, 'min_stock' => 0, 'deskripsi' => "- Siap cetak 300 DPI\n- Konsultasi ukuran", 'foto' => 'https://placehold.co/800x600/fde68a/1e293b.png?text=Desain+Kemasan'],
            ['nama_produk' => 'Pin Custom Peniti', 'kategori_id' => $katPrinting->id, 'type' => 'service', 'sku' => null, 'harga' => 3500, 'pricing_mode' => 'unit', 'unit_label' => 'pcs', 'min_order_qty' => 10, 'qty_step' => 5, 'price_tiers' => [['min_qty' => 50, 'unit_price' => 3000], ['min_qty' => 100, 'unit_price' => 2500]], 'cost_price' => 0, 'stock' => 0, 'min_stock' => 0, 'deskripsi' => "- Ukuran 4,4 cm dan 5,8 cm\n- Laminasi glossy/doff", 'foto' => 'https://placehold.co/800x600/e0f2fe/0f172a.png?text=Pin+Custom'],
            ['nama_produk' => 'Cetak Spanduk Flexi 280gr', 'kategori_id' => $katPrinting->id, 'type' => 'service', 'sku' => null, 'harga' => 25000, 'pricing_mode' => 'area_m2', 'unit_label' => 'm2', 'min_area_m2' => 1.00, 'cost_price' => 0, 'stock' => 0, 'min_stock' => 0, 'deskripsi' => "- Harga per m2\n- Gratis mata ayam", 'foto' => 'https://placehold.co/800x600/dbeafe/0f172a.png?text=Spanduk+Flexi'],
            ['nama_produk' => 'Cetak Kartu Nama 2 Sisi', 'kategori_id' => $katPrinting->id, 'type' => 'service', 'sku' => null, 'harga' => 45000, 'cost_price' => 0, 'stock' => 0, 'min_stock' => 0, 'deskripsi' => "- Art Carton 260gr isi 100", 'foto' => 'https://placehold.co/800x600/ede9fe/0f172a.png?text=Kartu+Nama'],
            ['nama_produk' => 'Jasa Install Ulang & Servis Laptop', 'kategori_id' => $katComputer->id, 'type' => 'service', 'sku' => null, 'harga' => 75000, 'cost_price' => 0, 'stock' => 0, 'min_stock' => 0, 'needs_design' => false, 'deskripsi' => "- Backup data aman\n- Aplikasi standar lengkap", 'foto' => 'https://placehold.co/800x600/dcfce7/0f172a.png?text=Servis+Laptop'],
            ['nama_produk' => 'Tinta Epson 003 Hitam 65ml', 'kategori_id' => $katComputer->id, 'type' => 'product', 'sku' => 'TNT-EPS-003-BK', 'harga' => 95000, 'cost_price' => 72000, 'stock' => 24, 'min_stock' => 5, 'deskripsi' => "- Original Epson L3110/L3210", 'foto' => 'https://placehold.co/800x600/f1f5f9/0f172a.png?text=Tinta+003+Hitam'],
            ['nama_produk' => 'Tinta Epson 003 Cyan 65ml', 'kategori_id' => $katComputer->id, 'type' => 'product', 'sku' => 'TNT-EPS-003-CY', 'harga' => 95000, 'cost_price' => 72000, 'stock' => 14, 'min_stock' => 5, 'deskripsi' => "- Original Cyan segel pabrik", 'foto' => 'https://placehold.co/800x600/cffafe/0f172a.png?text=Tinta+003+Cyan'],
            ['nama_produk' => 'Kertas Foto Glossy A4 (Isi 20)', 'kategori_id' => $katComputer->id, 'type' => 'product', 'sku' => 'KRT-GLS-A4', 'harga' => 32000, 'cost_price' => 21000, 'stock' => 18, 'min_stock' => 5, 'deskripsi' => "- 230gsm cepat kering", 'foto' => 'https://placehold.co/800x600/f3f4f6/0f172a.png?text=Kertas+Foto'],
            ['nama_produk' => 'Mouse Wireless Silent', 'kategori_id' => $katComputer->id, 'type' => 'product', 'sku' => 'ACC-MSE-01', 'harga' => 85000, 'cost_price' => 58000, 'stock' => 9, 'min_stock' => 3, 'deskripsi' => "- Nano receiver 2.4GHz", 'foto' => 'https://placehold.co/800x600/e2e8f0/0f172a.png?text=Mouse+Wireless'],
            ['nama_produk' => 'Flashdisk 32GB USB 3.0', 'kategori_id' => $katComputer->id, 'type' => 'product', 'sku' => 'STR-FD-32', 'harga' => 65000, 'cost_price' => 45000, 'stock' => 3, 'min_stock' => 5, 'deskripsi' => "- Kecepatan USB 3.0", 'foto' => 'https://placehold.co/800x600/cbd5e1/0f172a.png?text=Flashdisk+32GB'],
        ];

        $produks = collect();
        foreach ($specs as $spec) {
            $p = Produk::updateOrCreate(['nama_produk' => $spec['nama_produk']], [...$spec, 'is_active' => true]);
            $produks->put($p->nama_produk, $p);
        }

        $tintaHitam = $produks->get('Tinta Epson 003 Hitam 65ml');
        $tintaCyan = $produks->get('Tinta Epson 003 Cyan 65ml');
        $kertasFoto = $produks->get('Kertas Foto Glossy A4 (Isi 20)');
        $mouse = $produks->get('Mouse Wireless Silent');
        $flashdisk = $produks->get('Flashdisk 32GB USB 3.0');
        $desainLogo = $produks->get('Jasa Desain Logo UMKM');
        $spanduk = $produks->get('Cetak Spanduk Flexi 280gr');
        $pin = $produks->get('Pin Custom Peniti');

        // Restock log awal demo
        if (!StockMovement::where('type', 'restock_in')->where('notes', 'Stok awal demo supplier')->exists()) {
            StockMovement::create([
                'produk_id' => $tintaHitam->id,
                'user_id' => $admin->id,
                'type' => 'restock_in',
                'quantity' => 25,
                'stock_before' => 0,
                'stock_after' => 25,
                'unit_cost' => 72000,
                'notes' => 'Stok awal demo supplier',
            ]);
        }

        // Order 1: Walk-in DP 50% (partial) - siap didemokan pelunasan
        if (!Order::where('order_number', 'ORD-DEMO-0001')->exists()) {
            $o1 = Order::create([
                'order_number' => 'ORD-DEMO-0001',
                'created_by' => $admin->id,
                'channel' => 'walk_in',
                'customer_name' => 'Pak Hendra (Kopi Senja)',
                'customer_phone' => '081234567890',
                'delivery_method' => 'pickup',
                'status' => 'in_progress',
                'payment_status' => 'partial',
                'subtotal' => 250000,
                'discount' => 0,
                'shipping_cost' => 0,
                'total' => 250000,
                'paid_amount' => 125000,
                'due_date' => now()->addDay(),
                'notes' => 'Spanduk 4x1m + Desain logo',
            ]);
            $o1->items()->createMany([
                ['produk_id' => $desainLogo->id, 'item_type' => 'service', 'product_name' => $desainLogo->nama_produk, 'unit_price' => 150000, 'quantity' => 1, 'subtotal' => 150000],
                ['produk_id' => $spanduk->id, 'item_type' => 'service', 'product_name' => $spanduk->nama_produk, 'unit_price' => 25000, 'quantity' => 4, 'subtotal' => 100000, 'notes' => '4x1 meter mata ayam'],
            ]);
            OrderPayment::create([
                'order_id' => $o1->id,
                'received_by' => $admin->id,
                'type' => 'down_payment',
                'method' => 'cash',
                'amount' => 125000,
                'paid_at' => now()->subHours(3),
                'notes' => 'DP 50% di kasir',
            ]);
        }

        // Order 2: WhatsApp Belum Bayar (unpaid) + item fisik
        if (!Order::where('order_number', 'ORD-DEMO-0002')->exists()) {
            $o2 = Order::create([
                'order_number' => 'ORD-DEMO-0002',
                'created_by' => $admin->id,
                'channel' => 'whatsapp',
                'customer_name' => 'Ibu Ratna',
                'customer_phone' => '085678901234',
                'delivery_method' => 'delivery',
                'shipping_address' => 'Jl. Majapahit No. 22, Semarang',
                'status' => 'ready',
                'payment_status' => 'unpaid',
                'subtotal' => 180000,
                'discount' => 0,
                'shipping_cost' => 15000,
                'total' => 195000,
                'paid_amount' => 0,
                'notes' => 'Bayar COD saat kurir tiba',
            ]);
            $o2->items()->createMany([
                ['produk_id' => $tintaHitam->id, 'item_type' => 'product', 'product_name' => $tintaHitam->nama_produk, 'unit_price' => 95000, 'quantity' => 1, 'subtotal' => 95000],
                ['produk_id' => $mouse->id, 'item_type' => 'product', 'product_name' => $mouse->nama_produk, 'unit_price' => 85000, 'quantity' => 1, 'subtotal' => 85000],
            ]);
            StockMovement::create([
                'produk_id' => $tintaHitam->id,
                'user_id' => $admin->id,
                'type' => 'order_out',
                'quantity' => -1,
                'stock_before' => 25,
                'stock_after' => 24,
                'unit_cost' => 72000,
                'reference_type' => Order::class,
                'reference_id' => $o2->id,
                'notes' => 'Pesanan ORD-DEMO-0002 (Ibu Ratna)',
            ]);
        }

        // Order 3: Walk-in Lunas & Selesai
        if (!Order::where('order_number', 'ORD-DEMO-0003')->exists()) {
            $o3 = Order::create([
                'order_number' => 'ORD-DEMO-0003',
                'created_by' => $admin->id,
                'channel' => 'walk_in',
                'customer_name' => 'Himpunan Mahasiswa',
                'customer_phone' => '081999888777',
                'delivery_method' => 'pickup',
                'status' => 'completed',
                'payment_status' => 'paid',
                'subtotal' => 175000,
                'discount' => 0,
                'shipping_cost' => 0,
                'total' => 175000,
                'paid_amount' => 175000,
                'completed_at' => now()->subDay(),
            ]);
            $o3->items()->create([
                'produk_id' => $pin->id,
                'item_type' => 'service',
                'product_name' => $pin->nama_produk,
                'unit_price' => 3500,
                'quantity' => 50,
                'subtotal' => 175000,
                'notes' => 'Ukuran 5,8cm doff',
            ]);
            OrderPayment::create([
                'order_id' => $o3->id,
                'received_by' => $admin->id,
                'type' => 'full',
                'method' => 'qris',
                'amount' => 175000,
                'paid_at' => now()->subDay(),
                'notes' => 'QRIS Lunas',
            ]);
        }

        // Stock Opname: 1 Finalized + 1 Draft siap hitung
        $physicalProducts = [$tintaHitam, $tintaCyan, $kertasFoto, $mouse, $flashdisk];

        if (!StockOpname::where('opname_number', 'SO-DEMO-001')->exists()) {
            $so1 = StockOpname::create([
                'opname_number' => 'SO-DEMO-001',
                'user_id' => $admin->id,
                'opname_date' => now()->subDays(7)->toDateString(),
                'scope' => 'full',
                'status' => 'finalized',
                'notes' => 'Stock opname bulanan selesai',
                'finalized_at' => now()->subDays(7),
            ]);

            foreach ($physicalProducts as $idx => $p) {
                $diff = $idx === 4 ? -1 : 0; // Flashdisk selisih -1 rusak
                $sys = $p->stock - $diff;
                $so1->items()->create([
                    'produk_id' => $p->id,
                    'system_stock' => $sys,
                    'physical_stock' => $p->stock,
                    'difference' => $diff,
                    'unit_cost' => $p->cost_price,
                    'reason' => $diff !== 0 ? 'damaged' : null,
                    'notes' => $diff !== 0 ? '1 unit rusak kemasan' : null,
                ]);
                if ($diff !== 0) {
                    StockMovement::create([
                        'produk_id' => $p->id,
                        'user_id' => $admin->id,
                        'type' => 'opname_adjustment',
                        'quantity' => $diff,
                        'stock_before' => $sys,
                        'stock_after' => $p->stock,
                        'unit_cost' => $p->cost_price,
                        'reference_type' => StockOpname::class,
                        'reference_id' => $so1->id,
                        'notes' => '[damaged] Penyesuaian Stock Opname SO-DEMO-001',
                    ]);
                }
            }
        }

        if (!StockOpname::where('opname_number', 'SO-DEMO-002')->exists()) {
            $so2 = StockOpname::create([
                'opname_number' => 'SO-DEMO-002',
                'user_id' => $admin->id,
                'opname_date' => now()->toDateString(),
                'scope' => 'full',
                'status' => 'draft',
                'notes' => 'Draft opname siap hitung fisik & mode blind count',
            ]);
            foreach ($physicalProducts as $p) {
                $so2->items()->create([
                    'produk_id' => $p->id,
                    'system_stock' => $p->stock,
                    'physical_stock' => $p->stock,
                    'difference' => 0,
                    'unit_cost' => $p->cost_price,
                ]);
            }
        }

        Cache::forget('site_profile');
        Cache::forget('site_kategoris');
        Cache::forget('site_kontak');
        Cache::forget('site_active_popup');
        Cache::forget('home_highlighted');
        Cache::forget('home_recent_photos');
        foreach ([$katDesain->id, $katPrinting->id, $katComputer->id] as $katId) {
            Cache::forget('home_printing_' . $katId);
            Cache::forget('home_desain_' . $katId);
        }

        // Seed spesifikasi opsi dinamis (idempoten) untuk tiap variasi produk & jasa demo
        $optionBlueprints = [
            'Jasa Desain Logo UMKM' => [
                ['name' => 'Paket Konsep', 'is_required' => true, 'values' => [
                    ['label' => 'Paket Standar (2 Konsep, Revisi 3x)', 'price_delta' => 0],
                    ['label' => 'Paket Bisnis (4 Konsep + Brand Guideline)', 'price_delta' => 150000],
                ]],
                ['name' => 'Kecepatan Pengerjaan', 'is_required' => false, 'values' => [
                    ['label' => 'Express 24 Jam', 'price_delta' => 75000],
                ]],
            ],
            'Desain Kemasan Produk' => [
                ['name' => 'Jenis Kemasan', 'is_required' => true, 'values' => [
                    ['label' => 'Stiker / Label Kemasan', 'price_delta' => 0],
                    ['label' => 'Standing Pouch', 'price_delta' => 35000],
                    ['label' => 'Box Lipat / Kardus', 'price_delta' => 50000],
                ]],
                ['name' => 'File Master Cetak', 'is_required' => false, 'values' => [
                    ['label' => 'Sertakan File Master CDR / AI', 'price_delta' => 50000],
                ]],
            ],
            'Pin Custom Peniti' => [
                ['name' => 'Ukuran Pin', 'is_required' => true, 'values' => [
                    ['label' => '4,4 cm', 'price_delta' => 0],
                    ['label' => '5,8 cm', 'price_delta' => 1500],
                ]],
                ['name' => 'Laminasi', 'is_required' => false, 'values' => [
                    ['label' => 'Glossy', 'price_delta' => 0],
                    ['label' => 'Doff / Matte', 'price_delta' => 500],
                    ['label' => 'Kanvas', 'price_delta' => 1000],
                ]],
            ],
            'Cetak Spanduk Flexi 280gr' => [
                ['name' => 'Bahan Spanduk', 'is_required' => true, 'price_basis' => 'per_measure', 'values' => [
                    ['label' => 'Flexi China 280gr', 'price_delta' => 0],
                    ['label' => 'Flexi Korea 440gr', 'price_delta' => 15000],
                    ['label' => 'Albatros Indoor', 'price_delta' => 25000],
                ]],
                ['name' => 'Finishing', 'is_required' => true, 'price_basis' => 'per_unit', 'values' => [
                    ['label' => 'Mata Ayam 4 Sudut', 'price_delta' => 0],
                    ['label' => 'Selongsong Bambu', 'price_delta' => 2500],
                    ['label' => 'Potong Pas Tanpa Sisa', 'price_delta' => 0],
                ]],
                ['name' => 'Jasa Desain', 'is_required' => false, 'price_basis' => 'per_order', 'values' => [
                    ['label' => 'Tambah Jasa Desain Layout', 'price_delta' => 25000],
                ]],
            ],
            'Cetak Kartu Nama 2 Sisi' => [
                ['name' => 'Bahan Kertas', 'is_required' => true, 'values' => [
                    ['label' => 'Art Carton 260gr (Isi 100)', 'price_delta' => 0],
                    ['label' => 'Art Carton 310gr (Tebal)', 'price_delta' => 10000],
                    ['label' => 'Linen / Concord', 'price_delta' => 15000],
                ]],
                ['name' => 'Laminasi', 'is_required' => false, 'values' => [
                    ['label' => 'Glossy 2 Sisi', 'price_delta' => 15000],
                    ['label' => 'Doff / Matte 2 Sisi', 'price_delta' => 15000],
                ]],
                ['name' => 'Potong Sudut', 'is_required' => false, 'values' => [
                    ['label' => 'Sudut Tumpul (Rounded)', 'price_delta' => 10000],
                ]],
            ],
            'Jasa Install Ulang & Servis Laptop' => [
                ['name' => 'Paket Layanan', 'is_required' => true, 'values' => [
                    ['label' => 'Install Ulang OS + Driver', 'price_delta' => 0],
                    ['label' => 'Install Ulang + Office & Aplikasi Lengkap', 'price_delta' => 25000],
                    ['label' => 'Deep Cleaning + Ganti Thermal Paste', 'price_delta' => 50000],
                ]],
                ['name' => 'Layanan Tambahan', 'is_required' => false, 'values' => [
                    ['label' => 'Backup Data > 20 GB', 'price_delta' => 35000],
                ]],
            ],
            'Kertas Foto Glossy A4 (Isi 20)' => [
                ['name' => 'Tipe Permukaan', 'is_required' => true, 'values' => [
                    ['label' => 'High Glossy 230gsm', 'price_delta' => 0],
                    ['label' => 'Silky / Kulit Jeruk 260gsm', 'price_delta' => 5000],
                ]],
            ],
            'Flashdisk 32GB USB 3.0' => [
                ['name' => 'Varian Warna / Bodi', 'is_required' => true, 'values' => [
                    ['label' => 'Hitam Classic', 'price_delta' => 0],
                    ['label' => 'Silver Metal', 'price_delta' => 5000],
                ]],
            ],
        ];

        foreach ($optionBlueprints as $prodName => $groups) {
            $targetProd = $produks->get($prodName);
            if (!$targetProd || $targetProd->optionGroups()->exists()) {
                continue;
            }
            foreach ($groups as $gIdx => $gData) {
                $group = $targetProd->optionGroups()->create([
                    'name' => $gData['name'],
                    'is_required' => $gData['is_required'],
                    'price_basis' => $gData['price_basis'] ?? 'per_unit',
                    'sort_order' => $gIdx,
                ]);
                foreach ($gData['values'] as $vIdx => $vData) {
                    $group->values()->create([
                        'label' => $vData['label'],
                        'price_delta' => $vData['price_delta'],
                        'sort_order' => $vIdx,
                    ]);
                }
            }
        }
    }
}
