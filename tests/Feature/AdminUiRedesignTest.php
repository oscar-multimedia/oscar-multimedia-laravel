<?php

use App\Models\Kategori;
use App\Models\Order;
use App\Models\Produk;
use App\Models\StockOpname;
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
        ->assertSee('Riwayat Pembayaran')
        ->assertSee('Kirim Nota')
        ->assertSee('Kirim ke Email')
        ->assertSee('Kirim ke WhatsApp')
        ->assertSee('Salin Teks Nota')
        ->assertSee('Cetak Nota');
});

test('all admin pages render cleanly without blade errors, double escaping, invalid tables, or uncentered modals', function () {
    $this->seed(AdminDemoSeeder::class);
    $admin = User::where('role', 'admin')->firstOrFail();
    $order = Order::where('order_number', 'ORD-DEMO-0001')->firstOrFail();
    $opname = StockOpname::where('opname_number', 'SO-DEMO-002')->firstOrFail();

    // Uji produk dengan karakter '&' agar tidak mengalami double HTML escaping pada modal/katalog
    $kategori = Kategori::firstOrFail();
    Produk::create([
        'nama_produk' => 'Print & Laminating A3',
        'kategori_id' => $kategori->id,
        'type' => 'service',
        'harga' => 15000,
        'stock' => 0,
        'is_active' => true,
    ]);

    $routesToCheck = [
        route('dashboard'),
        route('admin.orders.index'),
        route('admin.orders.create'),
        route('admin.orders.show', $order),
        route('admin.orders.receipt', $order),
        route('admin.kategori.index'),
        route('admin.produk.index'),
        route('admin.stock-movements.index'),
        route('admin.stock-opnames.index'),
        route('admin.stock-opnames.show', $opname),
        route('admin.shipping.index'),
        route('admin.kontak.index'),
        route('admin.profile.index'),
        route('admin.popup.index'),
        route('admin.users.index'),
        route('admin.users.show', $admin),
    ];

    foreach ($routesToCheck as $url) {
        $resp = $this->actingAs($admin)->get($url)->assertStatus(200);
        $html = $resp->getContent();
        $resp->assertDontSee('&amp;amp;', false)
            ->assertDontSee('return confirm(', false);
        if ($url !== route('admin.orders.receipt', $order)) {
            $resp->assertSee('id="adminConfirmModal"', false)
                ->assertSee('data-confirm-form="logout-form"', false);
        }
        expect($html)->not->toMatch('/<tbody>\s*<thead>/i')
            ->and($html)->not->toMatch('/\bclass="[^"]*\bfont-mono\b(?!space)/i');

        // Pastikan setiap tombol submit di modal yg memakai form="..." merujuk ke <form id="..."> yang ada
        if (preg_match_all('/<button[^>]+form="([^"]+)"/', $html, $formRefs)) {
            foreach ($formRefs[1] as $formId) {
                expect($html)->toContain('id="' . $formId . '"');
            }
        }

        // Pastikan seluruh tombol aksi .btn-admin-* konsisten memiliki ikon Bootstrap Icons
        if (preg_match_all('/<(button|a)\b[^>]*class="[^"]*\bbtn-admin-(?:primary|secondary|danger(?:-solid)?)\b[^"]*"[^>]*>(.*?)<\/\1>/is', $html, $btnMatches)) {
            foreach ($btnMatches[2] as $innerHtml) {
                expect($innerHtml)->toMatch('/<i\b[^>]*class="[^"]*\bbi-/i');
            }
        }
    }

    $this->actingAs($admin)
        ->get(route('admin.orders.create'))
        ->assertStatus(200)
        ->assertSee('Buat Pesanan Baru')
        ->assertSee('Tinta Epson 003 Hitam 65ml')
        ->assertSee('catalogCategorySelect', false)
        ->assertSee('catalogPagination', false)
        ->assertSee('admin-receipt-card', false)
        ->assertSee('admin-auto-grow-textarea', false)
        ->assertSee('Ringkasan Nota');

    $this->actingAs($admin)
        ->get(route('admin.kategori.index'))
        ->assertStatus(200)
        ->assertSee('modal-dialog-centered', false);

    $this->actingAs($admin)
        ->get(route('admin.orders.index', ['search' => 'himpunan']))
        ->assertStatus(200)
        ->assertSee('data-auto-filter', false)
        ->assertSee('data-filter-results', false)
        ->assertSee('data-debounce="350"', false)
        ->assertDontSee('>Filter</button>', false)
        ->assertSee('Himpunan Mahasiswa')
        ->assertSee('ORD-DEMO-0003')
        ->assertDontSee('Pak Hendra');

    $this->actingAs($admin)
        ->get(route('admin.produk.index', ['search' => 'laminating']))
        ->assertStatus(200)
        ->assertSee('modal-dialog-centered', false)
        ->assertSee('data-auto-filter', false)
        ->assertSee('data-filter-results', false)
        ->assertSee('data-filter-modals', false)
        ->assertSee('data-debounce="350"', false)
        ->assertSee('data-searchable-select', false)
        ->assertSee('custom-select.css', false)
        ->assertSee('custom-select.js', false)
        ->assertSee('initSearchableSelects', false)
        ->assertDontSee('>Filter</button>', false)
        ->assertSee('Edit Item: Print &amp; Laminating A3', false);

    $this->actingAs($admin)
        ->get(route('admin.stock-movements.index'))
        ->assertStatus(200)
        ->assertSee('restockModal')
        ->assertSee('modal-dialog-centered', false)
        ->assertSee('data-auto-filter', false)
        ->assertSee('data-searchable-select', false)
        ->assertDontSee('>Filter</button>', false);

    $this->actingAs($admin)
        ->get(route('admin.stock-opnames.index'))
        ->assertStatus(200)
        ->assertSee('Mulai Sesi Stock Opname Baru')
        ->assertSee('data-searchable-select', false)
        ->assertSee('SO-DEMO-001');

    $this->actingAs($admin)
        ->get(route('admin.stock-opnames.show', $opname))
        ->assertStatus(200)
        ->assertSee('SO-DEMO-002')
        ->assertSee('Mode Blind Count')
        ->assertSee('Export Excel')
        ->assertSee('admin-metric-strip-3', false)
        ->assertSee('Simpan Hitung Fisik');

    $this->actingAs($admin)
        ->get(route('admin.users.index'))
        ->assertStatus(200)
        ->assertSee('Pelanggan &amp; Pengguna', false)
        ->assertSee('data-auto-filter', false)
        ->assertSee('data-filter-results', false)
        ->assertSee('data-filter-modals', false)
        ->assertSee('modal-dialog-centered', false)
        ->assertSee('createUserModal', false);

    $staff = User::factory()->staff()->create();
    $this->actingAs($staff)
        ->get(route('admin.users.index'))
        ->assertStatus(200)
        ->assertDontSee('createUserModal', false)
        ->assertDontSee('editUserModal', false)
        ->assertDontSee('resetPasswordModal', false)
        ->assertDontSee('Tambah Akun');

    // Uji hapus kategori dengan karakter '&' yg masih dipakai produk tidak double-escape
    $katAmp = Kategori::create(['nama_kategori' => 'Print & Fotokopi']);
    Produk::create([
        'nama_produk' => 'Fotokopi A4',
        'kategori_id' => $katAmp->id,
        'type' => 'service',
        'harga' => 500,
        'stock' => 0,
        'is_active' => true,
    ]);
    $this->actingAs($admin)
        ->delete(route('admin.kategori.destroy', $katAmp))
        ->assertRedirect(route('admin.kategori.index'))
        ->assertSessionHas('error', 'Kategori "Print & Fotokopi" tidak dapat dihapus karena masih digunakan oleh produk.');

    // Uji simpan kontak & validasi gagal menampilkan error
    $this->actingAs($admin)
        ->followingRedirects()
        ->post(route('admin.kontak.save'), ['alamat' => '', 'email' => 'bukan-email'])
        ->assertStatus(200)
        ->assertSee('alert-danger', false);
});

test('admin sidebar renders full Oscar logo inside circular frame with brand title', function () {
    $this->seed(AdminDemoSeeder::class);
    $admin = User::where('role', 'admin')->firstOrFail();

    \Illuminate\Support\Facades\Cache::forget('site_profile');
    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertStatus(200)
        ->assertSee('sidebar-brand-logo', false)
        ->assertSee('logo_oscar_old.png', false)
        ->assertSee('Oscar Multimedia')
        ->assertSee('Admin Panel')
        ->assertDontSee('sidebar-brand-mark', false);

    \App\Models\Profile::query()->update(['logo' => 'logo/oscar-sidebar-test.png']);
    \Illuminate\Support\Facades\Cache::forget('site_profile');

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertStatus(200)
        ->assertSee('sidebar-brand-logo', false)
        ->assertSee('logo/oscar-sidebar-test.png', false)
        ->assertDontSee('sidebar-brand-mark', false);
});
