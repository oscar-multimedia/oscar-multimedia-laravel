@extends('layouts.app')

@section('title', 'Detail Pengguna ' . $user->name)

@section('content')
    @php
        $isSuperAdmin = auth()->user()->isAdmin();
        $modalAction = old('_modal_action');
        $isSelf = $user->id === auth()->id();

        $roleTone = match($user->role) {
            'admin' => 'warning',
            'staff' => 'success',
            default => 'neutral',
        };
        $roleLabel = match($user->role) {
            'admin' => 'Admin',
            'staff' => 'Staf',
            default => 'Pelanggan',
        };

        $waDigits = $user->phone ? preg_replace('/\D+/', '', $user->phone) : '';
        if ($waDigits !== '' && str_starts_with($waDigits, '0')) {
            $waDigits = '62' . substr($waDigits, 1);
        }
        $waUrl = $waDigits !== '' ? 'https://wa.me/' . $waDigits : null;
    @endphp

    <x-admin.page-header
        :title="$user->name"
        :subtitle="'Terdaftar sejak ' . ($user->created_at?->format('d M Y H:i') ?? '-')"
        :backUrl="route('admin.users.index')">
        @if($isSuperAdmin)
            <x-slot:actions>
                <button type="button" class="btn-admin-secondary" data-bs-toggle="modal" data-bs-target="#resetPasswordModal">
                    <i class="bi bi-key"></i>
                    <span>Reset Sandi</span>
                </button>
                <button type="button" class="btn-admin-primary" data-bs-toggle="modal" data-bs-target="#editUserModal">
                    <i class="bi bi-pencil-square"></i>
                    <span>Edit Pengguna</span>
                </button>
            </x-slot:actions>
        @endif
    </x-admin.page-header>

    @if($errors->any())
        <div class="alert alert-danger py-2 small mb-3">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <x-admin.metric-strip class="admin-metric-strip-3">
        <x-admin.metric-item
            label="Total Pesanan"
            :value="number_format($summary['totalOrders'], 0, ',', '.')" />
        <x-admin.metric-item
            label="Pesanan Aktif"
            :value="number_format($summary['activeOrders'], 0, ',', '.')"
            :tone="$summary['activeOrders'] > 0 ? 'warning' : 'default'" />
        <x-admin.metric-item
            label="Total Belanja"
            :value="'Rp ' . number_format($summary['totalSpent'], 0, ',', '.')"
            tone="success" />
    </x-admin.metric-strip>

    <x-admin.card title="Informasi Akun" class="mb-4">
        <div class="row g-3">
            <div class="col-12 col-md-6 col-xl-4">
                <div class="small mb-1" style="color: var(--admin-muted);">Nama Lengkap</div>
                <div class="fw-semibold" style="color: var(--admin-text);">{{ $user->name }}</div>
            </div>
            <div class="col-12 col-md-6 col-xl-4">
                <div class="small mb-1" style="color: var(--admin-muted);">Alamat Email</div>
                <div class="fw-medium" style="color: var(--admin-text);">{{ $user->email }}</div>
            </div>
            <div class="col-12 col-md-6 col-xl-4">
                <div class="small mb-1" style="color: var(--admin-muted);">Nomor WhatsApp</div>
                <div>
                    @if($waUrl)
                        <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer" class="text-decoration-none fw-medium tabular-nums d-inline-flex align-items-center gap-1" style="color: var(--admin-success-text);">
                            <i class="bi bi-whatsapp"></i>
                            <span>{{ $user->phone }}</span>
                        </a>
                    @else
                        <span style="color: var(--admin-subtle);">-</span>
                    @endif
                </div>
            </div>
            <div class="col-12 col-md-6 col-xl-4">
                <div class="small mb-1" style="color: var(--admin-muted);">Role Akun</div>
                <div>
                    <x-admin.badge :tone="$roleTone">{{ $roleLabel }}</x-admin.badge>
                </div>
            </div>
            <div class="col-12 col-md-6 col-xl-4">
                <div class="small mb-1" style="color: var(--admin-muted);">Tanggal Daftar</div>
                <div style="color: var(--admin-text);">{{ $user->created_at?->format('d M Y H:i') ?? '-' }}</div>
            </div>
        </div>
    </x-admin.card>

    <div class="mb-2 d-flex align-items-center justify-content-between">
        <h2 class="h6 fw-semibold mb-0" style="color: var(--admin-text);">Riwayat Pesanan</h2>
    </div>

    <x-admin.table>
        <x-slot:head>
            <tr>
                <th>No. Order</th>
                <th class="d-none d-md-table-cell">Tanggal</th>
                <th class="d-none d-lg-table-cell">Sumber / Metode</th>
                <th class="text-center">Pembayaran</th>
                <th class="text-center">Status</th>
                <th class="text-end">Total</th>
                <th class="text-end">Aksi</th>
            </tr>
        </x-slot:head>

        <x-slot:body>
            @forelse($orders as $order)
                @php
                    $payTone = match($order->payment_status) {
                        'paid' => 'success',
                        'partial' => 'warning',
                        default => 'danger',
                    };
                    $payLabel = match($order->payment_status) {
                        'paid' => 'Lunas',
                        'partial' => 'DP',
                        default => 'Belum Bayar',
                    };
                    $statusTone = match($order->status) {
                        'completed' => 'success',
                        'cancelled' => 'danger',
                        'in_progress', 'ready' => 'warning',
                        default => 'neutral',
                    };
                    $statusLabel = match($order->status) {
                        'new' => 'Baru',
                        'in_progress' => 'Diproses',
                        'ready' => 'Siap',
                        'completed' => 'Selesai',
                        'cancelled' => 'Batal',
                        default => $order->status,
                    };
                @endphp
                <tr>
                    <td class="text-nowrap">
                        <div class="font-monospace fw-medium">{{ $order->order_number }}</div>
                        <div class="d-md-none" style="font-size: 0.72rem; color: var(--admin-muted);">{{ $order->created_at->format('d M Y H:i') }}</div>
                    </td>
                    <td class="d-none d-md-table-cell text-nowrap" style="color: var(--admin-muted);">
                        {{ $order->created_at->format('d M Y H:i') }}
                    </td>
                    <td class="d-none d-lg-table-cell text-nowrap" style="color: var(--admin-muted);">
                        {{ $order->channelLabel() }} / {{ $order->isPickup() ? 'Ambil di Toko' : 'Diantar' }}
                    </td>
                    <td class="text-center text-nowrap">
                        <x-admin.badge :tone="$payTone">{{ $payLabel }}</x-admin.badge>
                    </td>
                    <td class="text-center text-nowrap">
                        <x-admin.badge :tone="$statusTone">{{ $statusLabel }}</x-admin.badge>
                    </td>
                    <td class="text-end tabular-nums fw-medium text-nowrap">
                        Rp {{ number_format($order->total, 0, ',', '.') }}
                    </td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('admin.orders.show', $order) }}" class="btn-admin-secondary btn-admin-sm">
                            <i class="bi bi-eye"></i>
                            <span>Detail</span>
                        </a>
                    </td>
                </tr>
            @empty
                <x-admin.empty-state
                    icon="bi-receipt"
                    title="Belum ada riwayat pesanan"
                    description="Akun ini belum memiliki transaksi pesanan yang tercatat."
                    colspan="7" />
            @endforelse
        </x-slot:body>

        @if($orders->hasPages())
            <x-slot:footer>
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 small" style="color: var(--admin-muted);">
                    <span>Menampilkan {{ $orders->firstItem() }} sampai {{ $orders->lastItem() }} dari {{ $orders->total() }} pesanan</span>
                    <div>{{ $orders->links('pagination::bootstrap-4') }}</div>
                </div>
            </x-slot:footer>
        @endif
    </x-admin.table>

    @if($isSuperAdmin)
        @php
            $isEditError = $modalAction === 'edit';
            $isPwError = $modalAction === 'password';
        @endphp

        <x-admin.modal id="editUserModal"
                       :title="'Edit Pengguna ' . $user->name"
                       size="md"
                       formId="editUserForm"
                       submitLabel="Simpan Perubahan">
            <form id="editUserForm" method="POST" action="{{ route('admin.users.update', $user) }}" class="d-flex flex-column gap-3">
                @csrf
                @method('PUT')
                <input type="hidden" name="_modal_action" value="edit">

                <div>
                    <label for="editDetailName" class="form-label small fw-medium mb-1">Nama Lengkap <span class="text-danger">*</span></label>
                    <input type="text"
                           id="editDetailName"
                           name="name"
                           class="admin-input w-100 @if($isEditError) @error('name') is-invalid @enderror @endif"
                           value="{{ $isEditError ? old('name', $user->name) : $user->name }}"
                           required
                           minlength="2"
                           maxlength="255">
                    @if($isEditError)
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    @endif
                </div>

                <div>
                    <label for="editDetailEmail" class="form-label small fw-medium mb-1">Email <span class="text-danger">*</span></label>
                    <input type="email"
                           id="editDetailEmail"
                           name="email"
                           class="admin-input w-100 @if($isEditError) @error('email') is-invalid @enderror @endif"
                           value="{{ $isEditError ? old('email', $user->email) : $user->email }}"
                           required
                           maxlength="255">
                    @if($isEditError)
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    @endif
                </div>

                <div>
                    <label for="editDetailPhone" class="form-label small fw-medium mb-1">No. WhatsApp / HP</label>
                    <input type="tel"
                           id="editDetailPhone"
                           name="phone"
                           class="admin-input w-100 @if($isEditError) @error('phone') is-invalid @enderror @endif"
                           value="{{ $isEditError ? old('phone', $user->phone) : $user->phone }}"
                           inputmode="numeric"
                           data-digits-only
                           maxlength="15"
                           placeholder="Contoh 081234567890">
                    <div class="form-text" style="font-size: 0.74rem; color: var(--admin-muted);">Kosongkan jika tidak ada. Hanya angka 8 sampai 15 digit.</div>
                    @if($isEditError)
                        @error('phone')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    @endif
                </div>

                <div>
                    <label for="editDetailRole" class="form-label small fw-medium mb-1">Role <span class="text-danger">*</span></label>
                    @if($isSelf)
                        <input type="hidden" name="role" value="{{ $user->role }}">
                    @endif
                    <select id="editDetailRole"
                            @unless($isSelf) name="role" @endunless
                            class="admin-input form-select w-100 @if($isEditError) @error('role') is-invalid @enderror @endif"
                            @disabled($isSelf)
                            required>
                        @php $selectedRole = $isEditError ? old('role', $user->role) : $user->role; @endphp
                        <option value="customer" @selected($selectedRole === 'customer')>Pelanggan</option>
                        <option value="staff" @selected($selectedRole === 'staff')>Staf</option>
                        <option value="admin" @selected($selectedRole === 'admin')>Admin</option>
                    </select>
                    @if($isSelf)
                        <div class="form-text" style="font-size: 0.74rem; color: var(--admin-muted);">Role akun yang sedang aktif tidak dapat diturunkan.</div>
                    @endif
                    @if($isEditError)
                        @error('role')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    @endif
                </div>
            </form>
        </x-admin.modal>

        <x-admin.modal id="resetPasswordModal"
                       :title="'Reset Kata Sandi ' . $user->name"
                       size="md"
                       formId="resetPasswordForm"
                       submitLabel="Simpan Kata Sandi">
            <form id="resetPasswordForm" method="POST" action="{{ route('admin.users.password.update', $user) }}" class="d-flex flex-column gap-3">
                @csrf
                @method('PATCH')
                <input type="hidden" name="_modal_action" value="password">

                <div>
                    <label for="resetDetailPassword" class="form-label small fw-medium mb-1">Kata Sandi Baru <span class="text-danger">*</span></label>
                    <div class="position-relative">
                        <input type="password"
                               id="resetDetailPassword"
                               name="password"
                               class="admin-input w-100 pe-5 @if($isPwError) @error('password') is-invalid @enderror @endif"
                               required
                               minlength="8"
                               autocomplete="new-password"
                               placeholder="Minimal 8 karakter">
                        <button type="button"
                                data-toggle-password
                                data-target="resetDetailPassword"
                                class="btn btn-sm position-absolute top-50 end-0 translate-middle-y me-1 border-0 bg-transparent text-muted"
                                aria-label="Tampilkan atau sembunyikan kata sandi"
                                tabindex="-1">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                    @if($isPwError)
                        @error('password')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    @endif
                </div>

                <div>
                    <label for="resetDetailPasswordConfirmation" class="form-label small fw-medium mb-1">Konfirmasi Kata Sandi <span class="text-danger">*</span></label>
                    <div class="position-relative">
                        <input type="password"
                               id="resetDetailPasswordConfirmation"
                               name="password_confirmation"
                               class="admin-input w-100 pe-5"
                               required
                               minlength="8"
                               autocomplete="new-password"
                               placeholder="Ulangi kata sandi baru">
                        <button type="button"
                                data-toggle-password
                                data-target="resetDetailPasswordConfirmation"
                                class="btn btn-sm position-absolute top-50 end-0 translate-middle-y me-1 border-0 bg-transparent text-muted"
                                aria-label="Tampilkan atau sembunyikan konfirmasi kata sandi"
                                tabindex="-1">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>
            </form>
        </x-admin.modal>
    @endif
@endsection

@push('scripts')
<script>
    (function () {
        document.addEventListener('click', function (e) {
            const btn = e.target.closest('[data-toggle-password]');
            if (!btn) return;
            const input = btn.closest('.position-relative')?.querySelector('input')
                || (btn.getAttribute('data-target') ? document.getElementById(btn.getAttribute('data-target')) : null);
            if (!input) return;

            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            const icon = btn.querySelector('i');
            if (icon) {
                icon.classList.toggle('bi-eye', !show);
                icon.classList.toggle('bi-eye-slash', show);
            }
        });

        @if($errors->any() && $modalAction)
            let targetModalId = null;
            const modalAction = @json($modalAction);
            if (modalAction === 'edit') {
                targetModalId = 'editUserModal';
            } else if (modalAction === 'password') {
                targetModalId = 'resetPasswordModal';
            }
            if (targetModalId) {
                const el = document.getElementById(targetModalId);
                if (el && typeof bootstrap !== 'undefined') {
                    bootstrap.Modal.getOrCreateInstance(el).show();
                }
            }
        @endif
    })();
</script>
@endpush
