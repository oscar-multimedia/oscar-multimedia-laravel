<?php

use App\Models\Kategori;
use App\Models\Order;
use App\Models\OrderPayment;
use App\Models\OrderPaymentProof;
use App\Models\Produk;
use App\Models\StockMovement;
use App\Models\StockOpname;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

function createSampleOrderForUserTests(array $overrides = []): Order
{
    return Order::create(array_merge([
        'order_number' => 'ORD-TEST-' . uniqid(),
        'channel' => 'walk_in',
        'customer_name' => 'Pelanggan Uji',
        'delivery_method' => 'pickup',
        'status' => 'new',
        'payment_status' => 'unpaid',
        'subtotal' => 50000,
        'discount' => 0,
        'shipping_cost' => 0,
        'total' => 50000,
        'paid_amount' => 0,
    ], $overrides));
}

test('admin can view users index and detail, filter by role and safe search, and paginate at 10 per page', function () {
    $admin = User::factory()->create(['name' => 'Super Admin', 'email' => 'superadmin@oscar.test']);
    $staff = User::factory()->staff()->create([
        'name' => 'Kasir Toko',
        'email' => 'kasir@oscar.test',
        'phone' => '081299990001',
    ]);
    $customerA = User::factory()->customer()->create([
        'name' => 'Rina 100% Percetakan',
        'email' => 'rina_cust@oscar.test',
        'phone' => '085612345678',
    ]);
    $customerB = User::factory()->customer()->create([
        'name' => 'Budi Santoso',
        'email' => 'budi\\slash@oscar.test',
        'phone' => '081355556666',
    ]);

    foreach (range(1, 9) as $i) {
        User::factory()->customer()->create([
            'name' => sprintf('Pelanggan Extra %02d', $i),
            'email' => sprintf('extra%02d@oscar.test', $i),
        ]);
    }

    createSampleOrderForUserTests([
        'customer_id' => $customerA->id,
        'customer_name' => $customerA->name,
        'total' => 120000,
        'status' => 'completed',
        'payment_status' => 'paid',
        'paid_amount' => 120000,
    ]);
    createSampleOrderForUserTests([
        'customer_id' => $customerA->id,
        'customer_name' => $customerA->name,
        'total' => 50000,
        'status' => 'cancelled',
    ]);

    // Total users = 13 -> page 1 shows 10, page 2 shows 3
    $this->actingAs($admin)
        ->get(route('admin.users.index'))
        ->assertOk()
        ->assertSee('Menampilkan 1 sampai 10 dari 13 pengguna')
        ->assertSee('Pelanggan Extra 09');

    $this->actingAs($admin)
        ->get(route('admin.users.index', ['page' => 2]))
        ->assertOk()
        ->assertSee('Menampilkan 11 sampai 13 dari 13 pengguna')
        ->assertSee('Super Admin');

    // Role filter
    $this->actingAs($admin)
        ->get(route('admin.users.index', ['role' => 'staff']))
        ->assertOk()
        ->assertSee('Kasir Toko')
        ->assertDontSee('Budi Santoso');

    $this->actingAs($admin)
        ->get(route('admin.users.index', ['role' => 'customer']))
        ->assertOk()
        ->assertSee('Budi Santoso')
        ->assertDontSee('Kasir Toko');

    // Case-insensitive search on name, email, phone + wildcard escaping (%, _, \)
    $this->actingAs($admin)
        ->get(route('admin.users.index', ['search' => 'KASIR']))
        ->assertOk()
        ->assertSee('Kasir Toko')
        ->assertDontSee('Budi Santoso');

    $this->actingAs($admin)
        ->get(route('admin.users.index', ['search' => '08561234']))
        ->assertOk()
        ->assertSee('Rina 100% Percetakan')
        ->assertDontSee('Kasir Toko');

    $this->actingAs($admin)
        ->get(route('admin.users.index', ['search' => '100%']))
        ->assertOk()
        ->assertSee('Rina 100% Percetakan')
        ->assertDontSee('Budi Santoso');

    $this->actingAs($admin)
        ->get(route('admin.users.index', ['search' => 'rina_cust']))
        ->assertOk()
        ->assertSee('Rina 100% Percetakan')
        ->assertDontSee('Budi Santoso');

    $this->actingAs($admin)
        ->get(route('admin.users.index', ['search' => 'budi\\slash']))
        ->assertOk()
        ->assertSee('Budi Santoso')
        ->assertDontSee('Rina 100% Percetakan');

    // Detail user shows non-cancelled summary & order history
    $this->actingAs($admin)
        ->get(route('admin.users.show', $customerA))
        ->assertOk()
        ->assertSee('Rina 100% Percetakan')
        ->assertSee('https://wa.me/6285612345678', false)
        ->assertSee('Rp 120.000');

    // Array query parameters (?search[]=abc&role[]=admin) return 200 safely
    $this->actingAs($admin)
        ->get(route('admin.users.index', ['search' => ['abc'], 'role' => ['admin']]))
        ->assertOk()
        ->assertSee('Super Admin');
});

test('staff can view user list and detail without management buttons and gets 403 on mutations', function () {
    $staff = User::factory()->staff()->create();
    $target = User::factory()->customer()->create();

    $this->actingAs($staff)
        ->get(route('admin.users.index'))
        ->assertOk()
        ->assertSee($target->name)
        ->assertDontSee('Tambah Akun')
        ->assertDontSee('createUserModal', false)
        ->assertDontSee('editUserModal', false)
        ->assertDontSee('resetPasswordModal', false);

    $this->actingAs($staff)
        ->get(route('admin.users.show', $target))
        ->assertOk()
        ->assertSee($target->name)
        ->assertDontSee('Edit Pengguna')
        ->assertDontSee('Reset Sandi');

    $this->actingAs($staff)->post(route('admin.users.store'), [
        'name' => 'Staf Baru',
        'email' => 'stafbaru@oscar.test',
        'role' => 'staff',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])->assertStatus(403);

    $this->actingAs($staff)->put(route('admin.users.update', $target), [
        'name' => 'Ubah Nama',
        'email' => $target->email,
        'role' => 'customer',
    ])->assertStatus(403);

    $this->actingAs($staff)->patch(route('admin.users.password.update', $target), [
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])->assertStatus(403);

    $this->actingAs($staff)->delete(route('admin.users.destroy', $target))
        ->assertStatus(403);
});

test('customer receives 403 on all admin users endpoints', function () {
    $customer = User::factory()->customer()->create();
    $other = User::factory()->customer()->create();

    $this->actingAs($customer)->get(route('admin.users.index'))->assertStatus(403);
    $this->actingAs($customer)->get(route('admin.users.show', $other))->assertStatus(403);
    $this->actingAs($customer)->post(route('admin.users.store'), [])->assertStatus(403);
    $this->actingAs($customer)->put(route('admin.users.update', $other), [])->assertStatus(403);
    $this->actingAs($customer)->patch(route('admin.users.password.update', $other), [])->assertStatus(403);
    $this->actingAs($customer)->delete(route('admin.users.destroy', $other))->assertStatus(403);
});

test('admin can create staff and admin accounts and validation rejects invalid inputs in Indonesian', function () {
    $admin = User::factory()->create(['email' => 'Owner@Oscar.Test']);

    // Valid staff with uppercase email and whitespace phone
    $this->actingAs($admin)->post(route('admin.users.store'), [
        '_modal_action' => 'create',
        'name' => '  Kasir Satu  ',
        'email' => '  KASIR.Satu@Oscar.Test ',
        'phone' => '   ',
        'role' => 'staff',
        'password' => 'rahasia123',
        'password_confirmation' => 'rahasia123',
    ])->assertRedirect(route('admin.users.index'));

    $createdStaff = User::where('email', 'kasir.satu@oscar.test')->firstOrFail();
    expect($createdStaff->name)->toBe('Kasir Satu')
        ->and($createdStaff->phone)->toBeNull()
        ->and($createdStaff->role)->toBe('staff')
        ->and(Hash::check('rahasia123', $createdStaff->password))->toBeTrue();

    // Valid admin with phone
    $this->actingAs($admin)->post(route('admin.users.store'), [
        '_modal_action' => 'create',
        'name' => 'Admin Dua',
        'email' => 'admin2@oscar.test',
        'phone' => '081234567890',
        'role' => 'admin',
        'password' => 'rahasia123',
        'password_confirmation' => 'rahasia123',
    ])->assertRedirect(route('admin.users.index'));

    expect(User::where('email', 'admin2@oscar.test')->firstOrFail()->role)->toBe('admin');

    // Duplicate email (different casing), invalid phone, role customer, short password
    $res = $this->actingAs($admin)->post(route('admin.users.store'), [
        '_modal_action' => 'create',
        'name' => 'Duplikat',
        'email' => 'KASIR.SATU@oscar.test',
        'phone' => '123abc',
        'role' => 'customer',
        'password' => '1234567',
        'password_confirmation' => 'beda1234',
    ]);

    $res->assertStatus(302)->assertSessionHasErrors(['email', 'phone', 'role', 'password']);
    expect(session('errors')->first('email'))->toBe('Alamat email sudah terdaftar.')
        ->and(session('errors')->first('phone'))->toBe('No. WhatsApp / HP harus berupa angka saja (8 sampai 15 digit).')
        ->and(session('errors')->first('role'))->toBe('Role akun baru hanya dapat diisi Admin atau Staf.')
        ->and(session('errors')->first('password'))->toContain('minimal 8 karakter');

    // Password confirmation mismatch
    $mismatchRes = $this->actingAs($admin)->post(route('admin.users.store'), [
        '_modal_action' => 'create',
        'name' => 'Tes Konfirmasi',
        'email' => 'konfirmasi@oscar.test',
        'role' => 'staff',
        'password' => 'password123',
        'password_confirmation' => 'password456',
    ]);
    $mismatchRes->assertStatus(302)->assertSessionHasErrors('password');
    expect(session('errors')->first('password'))->toBe('Konfirmasi kata sandi tidak cocok.');

    // Failed modal validation keeps old() and error scoped only to target _modal_action
    $otherUser = User::factory()->customer()->create([
        'name' => 'Pelanggan Tetap',
        'email' => 'tetap@oscar.test',
    ]);
    $scopedRes = $this->actingAs($admin)
        ->from(route('admin.users.index'))
        ->followingRedirects()
        ->put(route('admin.users.update', $createdStaff), [
            '_modal_action' => 'edit_' . $createdStaff->id,
            'name' => 'Nama Gagal Bocor',
            'email' => 'bukan-email-valid',
            'role' => 'staff',
        ]);

    $scopedRes->assertOk()
        ->assertSee('value="Nama Gagal Bocor"', false)
        ->assertSee('editUserModal' . $createdStaff->id, false);

    $html = $scopedRes->getContent();
    $otherModalPos = strpos($html, 'id="editUserModal' . $otherUser->id . '"');
    $otherResetPos = strpos($html, 'id="resetPasswordModal' . $otherUser->id . '"');
    $targetModalPos = strpos($html, 'id="editUserModal' . $createdStaff->id . '"');
    $targetResetPos = strpos($html, 'id="resetPasswordModal' . $createdStaff->id . '"');
    $createModalPos = strpos($html, 'id="createUserModal"');

    expect($otherModalPos)->not->toBeFalse()
        ->and($otherResetPos)->not->toBeFalse()
        ->and($otherResetPos)->toBeGreaterThan($otherModalPos)
        ->and($targetModalPos)->not->toBeFalse()
        ->and($targetResetPos)->not->toBeFalse()
        ->and($targetResetPos)->toBeGreaterThan($targetModalPos)
        ->and($createModalPos)->not->toBeFalse();

    $createFormEndPos = strpos($html, '</form>', $createModalPos);
    expect($createFormEndPos)->not->toBeFalse();

    $otherModalChunk = substr($html, $otherModalPos, $otherResetPos - $otherModalPos);
    $targetModalChunk = substr($html, $targetModalPos, $targetResetPos - $targetModalPos);
    $createModalChunk = substr($html, $createModalPos, $createFormEndPos - $createModalPos);

    expect($targetModalChunk)->toContain('Nama Gagal Bocor')
        ->and($targetModalChunk)->toContain('is-invalid')
        ->and($otherModalChunk)->not->toContain('Nama Gagal Bocor')
        ->and($otherModalChunk)->not->toContain('is-invalid')
        ->and($createModalChunk)->not->toContain('Nama Gagal Bocor')
        ->and($createModalChunk)->not->toContain('is-invalid');
});

test('admin can update other user role and profile while blocking self-demotion and last-admin demotion', function () {
    $onlyAdmin = User::factory()->create(['role' => 'admin', 'email' => 'only@oscar.test']);
    $otherUser = User::factory()->customer()->create(['email' => 'pelanggan@oscar.test']);

    // Self-demotion blocked (even when another admin exists or not)
    $secondAdmin = User::factory()->create(['role' => 'admin', 'email' => 'second@oscar.test']);

    $this->actingAs($onlyAdmin)->put(route('admin.users.update', $onlyAdmin), [
        '_modal_action' => 'edit_' . $onlyAdmin->id,
        'name' => $onlyAdmin->name,
        'email' => $onlyAdmin->email,
        'role' => 'staff',
    ])->assertStatus(302)->assertSessionHasErrors('role');
    expect(session('errors')->first('role'))->toBe('Anda tidak dapat menurunkan role akun Anda sendiri.')
        ->and($onlyAdmin->fresh()->role)->toBe('admin');

    // Admin can demote another admin when >= 2 admins exist
    $this->actingAs($onlyAdmin)->put(route('admin.users.update', $secondAdmin), [
        'name' => $secondAdmin->name,
        'email' => $secondAdmin->email,
        'role' => 'staff',
    ])->assertRedirect();
    expect($secondAdmin->fresh()->role)->toBe('staff');

    // Now $onlyAdmin is the sole admin; updating other user succeeds
    $this->actingAs($onlyAdmin)->put(route('admin.users.update', $otherUser), [
        'name' => 'Pelanggan VIP',
        'email' => 'PELANGGAN.VIP@oscar.test',
        'phone' => '081234567899',
        'role' => 'staff',
    ])->assertRedirect();

    $otherUser->refresh();
    expect($otherUser->name)->toBe('Pelanggan VIP')
        ->and($otherUser->email)->toBe('pelanggan.vip@oscar.test')
        ->and($otherUser->phone)->toBe('081234567899')
        ->and($otherUser->role)->toBe('staff');

    // Last-admin demotion guard via HTTP: keep actingAdmin in memory while DB has only soleAdmin
    $actingAdmin = User::factory()->create(['role' => 'admin', 'email' => 'acting-demote@oscar.test']);
    $this->actingAs($actingAdmin);
    User::whereKey($actingAdmin->id)->update(['role' => 'staff']);

    $this->put(route('admin.users.update', $onlyAdmin), [
        '_modal_action' => 'edit_' . $onlyAdmin->id,
        'name' => $onlyAdmin->name,
        'email' => $onlyAdmin->email,
        'role' => 'staff',
    ])->assertStatus(302)->assertSessionHasErrors('role');
    expect(session('errors')->first('role'))->toBe('Tidak dapat menurunkan role satu-satunya admin yang tersisa.')
        ->and($onlyAdmin->fresh()->role)->toBe('admin');
});

test('admin can reset user password so user can log in with new password and rejects invalid passwords', function () {
    $admin = User::factory()->create();
    $staff = User::factory()->staff()->create(['email' => 'staffreset@oscar.test']);

    // Invalid short / mismatch password
    $this->actingAs($admin)->patch(route('admin.users.password.update', $staff), [
        '_modal_action' => 'password_' . $staff->id,
        'password' => 'abc',
        'password_confirmation' => 'xyz',
    ])->assertStatus(302)->assertSessionHasErrors('password');

    // Valid reset
    $this->actingAs($admin)->patch(route('admin.users.password.update', $staff), [
        '_modal_action' => 'password_' . $staff->id,
        'password' => 'SandiBaru123',
        'password_confirmation' => 'SandiBaru123',
    ])->assertRedirect();

    $staff->refresh();
    expect(Hash::check('SandiBaru123', $staff->password))->toBeTrue();

    // Verify login works with new password after logging out admin
    $this->post('/logout');
    $this->assertGuest();

    $this->post('/login', [
        'email' => 'staffreset@oscar.test',
        'password' => 'SandiBaru123',
    ])->assertRedirect(route('dashboard'));
    $this->assertAuthenticatedAs($staff);
});

test('admin can delete clean user and is blocked from deleting self, last admin, or users with operational relations', function () {
    $admin = User::factory()->create();
    $cleanUser = User::factory()->customer()->create();

    // 1. Delete clean user succeeds
    $this->actingAs($admin)
        ->delete(route('admin.users.destroy', $cleanUser))
        ->assertRedirect(route('admin.users.index'))
        ->assertSessionHas('success', 'Akun pengguna berhasil dihapus.');
    expect(User::find($cleanUser->id))->toBeNull();

    // 2. Self deletion blocked
    $this->actingAs($admin)
        ->delete(route('admin.users.destroy', $admin))
        ->assertRedirect(route('admin.users.index'))
        ->assertSessionHas('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
    expect(User::find($admin->id))->not->toBeNull();

    // 2b. Last-admin deletion blocked via HTTP (actingAdmin in memory, DB has only $admin as admin)
    $actingAdmin = User::factory()->create(['role' => 'admin', 'email' => 'acting-delete@oscar.test']);
    $this->actingAs($actingAdmin);
    User::whereKey($actingAdmin->id)->update(['role' => 'staff']);

    $this->delete(route('admin.users.destroy', $admin))
        ->assertRedirect(route('admin.users.index'))
        ->assertSessionHas('error', 'Tidak dapat menghapus satu-satunya akun admin yang tersisa.');
    expect(User::find($admin->id))->not->toBeNull();

    // Restore actingAs($admin) for remaining FK tests
    $this->actingAs($admin);

    // Setup shared category & product for FK tests
    $kategori = Kategori::create(['nama_kategori' => 'Percetakan Uji']);
    $produk = Produk::create([
        'nama_produk' => 'Kertas Art Paper',
        'kategori_id' => $kategori->id,
        'type' => 'product',
        'harga' => 10000,
        'stock' => 20,
        'min_stock' => 5,
        'is_active' => true,
    ]);

    // 3. orders.customer_id
    $custWithOrder = User::factory()->customer()->create();
    $order = createSampleOrderForUserTests(['customer_id' => $custWithOrder->id]);
    $this->actingAs($admin)
        ->delete(route('admin.users.destroy', $custWithOrder))
        ->assertRedirect(route('admin.users.index'))
        ->assertSessionHas('error', 'Akun tidak dapat dihapus karena masih memiliki riwayat pesanan atau aktivitas operasional.');
    expect(User::find($custWithOrder->id))->not->toBeNull();

    // 4. orders.created_by
    $creatorStaff = User::factory()->staff()->create();
    createSampleOrderForUserTests(['created_by' => $creatorStaff->id]);
    $this->actingAs($admin)
        ->delete(route('admin.users.destroy', $creatorStaff))
        ->assertSessionHas('error');
    expect(User::find($creatorStaff->id))->not->toBeNull();

    // 5. order_payments.received_by
    $cashierStaff = User::factory()->staff()->create();
    OrderPayment::create([
        'order_id' => $order->id,
        'received_by' => $cashierStaff->id,
        'type' => 'down_payment',
        'method' => 'cash',
        'amount' => 10000,
        'paid_at' => now(),
    ]);
    $this->actingAs($admin)
        ->delete(route('admin.users.destroy', $cashierStaff))
        ->assertSessionHas('error');
    expect(User::find($cashierStaff->id))->not->toBeNull();

    // 6. order_payment_proofs.verified_by
    $verifierStaff = User::factory()->staff()->create();
    OrderPaymentProof::create([
        'order_id' => $order->id,
        'method' => 'transfer',
        'claimed_amount' => 10000,
        'proof_image_path' => 'proofs/sample.jpg',
        'status' => 'approved',
        'verified_by' => $verifierStaff->id,
        'verified_at' => now(),
    ]);
    $this->actingAs($admin)
        ->delete(route('admin.users.destroy', $verifierStaff))
        ->assertSessionHas('error');
    expect(User::find($verifierStaff->id))->not->toBeNull();

    // 7. stock_movements.user_id
    $stockStaff = User::factory()->staff()->create();
    StockMovement::create([
        'produk_id' => $produk->id,
        'user_id' => $stockStaff->id,
        'type' => 'in',
        'quantity' => 5,
        'stock_before' => 20,
        'stock_after' => 25,
    ]);
    $this->actingAs($admin)
        ->delete(route('admin.users.destroy', $stockStaff))
        ->assertSessionHas('error');
    expect(User::find($stockStaff->id))->not->toBeNull();

    // 8. stock_opnames.user_id
    $opnameStaff = User::factory()->staff()->create();
    StockOpname::create([
        'opname_number' => 'SO-TEST-001',
        'user_id' => $opnameStaff->id,
        'opname_date' => now()->toDateString(),
        'scope' => 'full',
        'status' => 'draft',
    ]);
    $this->actingAs($admin)
        ->delete(route('admin.users.destroy', $opnameStaff))
        ->assertSessionHas('error');
    expect(User::find($opnameStaff->id))->not->toBeNull();
});
