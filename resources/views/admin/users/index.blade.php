@extends('layouts.app')

@section('title', 'Pelanggan & Pengguna')

@section('content')
    @php
        $isSuperAdmin = auth()->user()->isAdmin();
        $modalAction = old('_modal_action');
    @endphp

    <x-admin.page-header
        title="Pelanggan & Pengguna"
        subtitle="Kelola akun pelanggan toko, staf kasir, dan administrator">
        @if($isSuperAdmin)
            <x-slot:actions>
                <button type="button" class="btn-admin-primary" data-bs-toggle="modal" data-bs-target="#createUserModal">
                    <i class="bi bi-person-plus"></i>
                    <span>Tambah Akun</span>
                </button>
            </x-slot:actions>
        @endif
    </x-admin.page-header>

    <x-admin.metric-strip>
        <x-admin.metric-item
            label="Total Pengguna"
            :value="number_format($stats['totalUsers'], 0, ',', '.')" />
        <x-admin.metric-item
            label="Total Pelanggan"
            :value="number_format($stats['totalCustomers'], 0, ',', '.')"
            tone="success" />
        <x-admin.metric-item
            label="Admin & Staf"
            :value="number_format($stats['totalInternal'], 0, ',', '.')"
            tone="warning" />
        <x-admin.metric-item
            label="Pelanggan Baru 30 Hari"
            :value="number_format($stats['newCustomersLast30Days'], 0, ',', '.')" />
    </x-admin.metric-strip>

    @if($errors->any())
        <div class="alert alert-danger py-2 small mb-3">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <x-admin.table>
        <x-slot:toolbar>
            <form method="GET" action="{{ route('admin.users.index') }}" data-auto-filter class="row g-2 align-items-center">
                <div class="col-12 col-xl">
                    <div class="admin-search-wrap">
                        <i class="bi bi-search admin-search-icon"></i>
                        <input type="text"
                               name="search"
                               data-debounce="350"
                               class="admin-input admin-search-input w-100"
                               value="{{ is_string(request('search')) ? request('search') : '' }}"
                               placeholder="Cari nama, email, atau nomor WhatsApp">
                    </div>
                </div>
                <div class="col-12 col-sm-7 col-xl-3">
                    <select name="role" class="admin-input form-select w-100">
                        <option value="">Semua Role</option>
                        <option value="customer" @selected(request('role') === 'customer')>Pelanggan</option>
                        <option value="staff" @selected(request('role') === 'staff')>Staf</option>
                        <option value="admin" @selected(request('role') === 'admin')>Admin</option>
                    </select>
                </div>
                <div class="col-12 col-sm-5 col-xl-auto d-flex justify-content-sm-end">
                    <a href="{{ route('admin.users.index') }}" class="btn-admin-secondary w-100 w-sm-auto" data-filter-reset>
                        <i class="bi bi-arrow-counterclockwise"></i>
                        <span>Reset</span>
                    </a>
                </div>
            </form>
        </x-slot:toolbar>

        <x-slot:head>
            <tr>
                <th>Pengguna</th>
                <th class="d-none d-md-table-cell">WhatsApp</th>
                <th>Role</th>
                <th class="text-end">Total Pesanan</th>
                <th class="d-none d-lg-table-cell text-end">Total Belanja</th>
                <th class="d-none d-xl-table-cell">Tanggal Daftar</th>
                <th class="text-end">Aksi</th>
            </tr>
        </x-slot:head>

        <x-slot:body>
            @forelse($users as $user)
                @php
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
                @endphp
                <tr>
                    <td>
                        <div class="fw-medium">{{ $user->name }}</div>
                        <div style="font-size: 0.74rem; color: var(--admin-muted);">{{ $user->email }}</div>
                        @if($user->phone)
                            <div class="d-md-none tabular-nums" style="font-size: 0.72rem; color: var(--admin-subtle);">{{ $user->phone }}</div>
                        @endif
                    </td>
                    <td class="d-none d-md-table-cell tabular-nums text-nowrap" style="color: var(--admin-muted);">
                        {{ $user->phone ?: '-' }}
                    </td>
                    <td class="text-nowrap">
                        <x-admin.badge :tone="$roleTone">{{ $roleLabel }}</x-admin.badge>
                    </td>
                    <td class="text-end tabular-nums text-nowrap">
                        {{ number_format((int) ($user->customer_orders_count ?? 0), 0, ',', '.') }}
                    </td>
                    <td class="d-none d-lg-table-cell text-end tabular-nums fw-medium text-nowrap">
                        Rp {{ number_format((int) ($user->total_spent ?? 0), 0, ',', '.') }}
                    </td>
                    <td class="d-none d-xl-table-cell text-nowrap" style="color: var(--admin-muted);">
                        {{ $user->created_at?->format('d M Y') ?? '-' }}
                    </td>
                    <td class="text-end text-nowrap">
                        <div class="d-inline-flex gap-1">
                            <a href="{{ route('admin.users.show', $user) }}" class="btn-admin-secondary btn-admin-sm">
                                <i class="bi bi-eye"></i>
                                <span>Detail</span>
                            </a>
                            @if($isSuperAdmin)
                                <button type="button"
                                        class="btn-admin-secondary btn-admin-sm"
                                        data-bs-toggle="modal"
                                        data-bs-target="#editUserModal{{ $user->id }}">
                                    <i class="bi bi-pencil-square"></i>
                                    <span>Edit</span>
                                </button>
                                <button type="button"
                                        class="btn-admin-secondary btn-admin-sm"
                                        data-bs-toggle="modal"
                                        data-bs-target="#resetPasswordModal{{ $user->id }}">
                                    <i class="bi bi-key"></i>
                                    <span>Sandi</span>
                                </button>
                                @if($user->id !== auth()->id())
                                    <form action="{{ route('admin.users.destroy', $user) }}"
                                          method="POST"
                                          class="d-inline"
                                          data-confirm
                                          data-confirm-title="Hapus Akun Pengguna"
                                          data-confirm-message="Yakin ingin menghapus akun &quot;{{ $user->name }}&quot;?"
                                          data-confirm-label="Ya, Hapus"
                                          data-confirm-icon="bi-trash"
                                          data-confirm-tone="danger">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-admin-danger btn-admin-sm">
                                            <i class="bi bi-trash"></i>
                                            <span>Hapus</span>
                                        </button>
                                    </form>
                                @endif
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <x-admin.empty-state
                    icon="bi-people"
                    title="Belum ada pengguna ditemukan"
                    description="Sesuaikan kata kunci pencarian atau pilih filter role yang lain."
                    colspan="7" />
            @endforelse
        </x-slot:body>

        @if($users->hasPages())
            <x-slot:footer>
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 small" style="color: var(--admin-muted);">
                    <span>Menampilkan {{ $users->firstItem() }} sampai {{ $users->lastItem() }} dari {{ $users->total() }} pengguna</span>
                    <div>{{ $users->links('pagination::bootstrap-4') }}</div>
                </div>
            </x-slot:footer>
        @endif
    </x-admin.table>

    @if($isSuperAdmin)
        {{-- Modal Edit & Reset Sandi per Pengguna (dibungkus data-filter-modals agar sinkron setelah filter swap) --}}
        <div data-filter-modals>
            @foreach($users as $user)
                @php
                    $editAction = 'edit_' . $user->id;
                    $isEditError = $modalAction === $editAction;
                    $pwAction = 'password_' . $user->id;
                    $isPwError = $modalAction === $pwAction;
                    $isSelf = $user->id === auth()->id();
                @endphp

                <x-admin.modal :id="'editUserModal' . $user->id"
                               :title="'Edit Pengguna ' . $user->name"
                               size="md"
                               :formId="'editUserForm' . $user->id"
                               submitLabel="Simpan Perubahan">
                    <form id="editUserForm{{ $user->id }}" method="POST" action="{{ route('admin.users.update', $user) }}" class="d-flex flex-column gap-3">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="_modal_action" value="{{ $editAction }}">

                        <div>
                            <label for="editName{{ $user->id }}" class="form-label small fw-medium mb-1">Nama Lengkap <span class="text-danger">*</span></label>
                            <input type="text"
                                   id="editName{{ $user->id }}"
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
                            <label for="editEmail{{ $user->id }}" class="form-label small fw-medium mb-1">Email <span class="text-danger">*</span></label>
                            <input type="email"
                                   id="editEmail{{ $user->id }}"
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
                            <label for="editPhone{{ $user->id }}" class="form-label small fw-medium mb-1">No. WhatsApp / HP</label>
                            <input type="tel"
                                   id="editPhone{{ $user->id }}"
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
                            <label for="editRole{{ $user->id }}" class="form-label small fw-medium mb-1">Role <span class="text-danger">*</span></label>
                            @if($isSelf)
                                <input type="hidden" name="role" value="{{ $user->role }}">
                            @endif
                            <select id="editRole{{ $user->id }}"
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

                <x-admin.modal :id="'resetPasswordModal' . $user->id"
                               :title="'Reset Kata Sandi ' . $user->name"
                               size="md"
                               :formId="'resetPasswordForm' . $user->id"
                               submitLabel="Simpan Kata Sandi">
                    <form id="resetPasswordForm{{ $user->id }}" method="POST" action="{{ route('admin.users.password.update', $user) }}" class="d-flex flex-column gap-3">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="_modal_action" value="{{ $pwAction }}">

                        <div>
                            <label for="resetPassword{{ $user->id }}" class="form-label small fw-medium mb-1">Kata Sandi Baru <span class="text-danger">*</span></label>
                            <div class="position-relative">
                                <input type="password"
                                       id="resetPassword{{ $user->id }}"
                                       name="password"
                                       class="admin-input w-100 pe-5 @if($isPwError) @error('password') is-invalid @enderror @endif"
                                       required
                                       minlength="8"
                                       autocomplete="new-password"
                                       placeholder="Minimal 8 karakter">
                                <button type="button"
                                        data-toggle-password
                                        data-target="resetPassword{{ $user->id }}"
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
                            <label for="resetPasswordConfirmation{{ $user->id }}" class="form-label small fw-medium mb-1">Konfirmasi Kata Sandi <span class="text-danger">*</span></label>
                            <div class="position-relative">
                                <input type="password"
                                       id="resetPasswordConfirmation{{ $user->id }}"
                                       name="password_confirmation"
                                       class="admin-input w-100 pe-5"
                                       required
                                       minlength="8"
                                       autocomplete="new-password"
                                       placeholder="Ulangi kata sandi baru">
                                <button type="button"
                                        data-toggle-password
                                        data-target="resetPasswordConfirmation{{ $user->id }}"
                                        class="btn btn-sm position-absolute top-50 end-0 translate-middle-y me-1 border-0 bg-transparent text-muted"
                                        aria-label="Tampilkan atau sembunyikan konfirmasi kata sandi"
                                        tabindex="-1">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>
                    </form>
                </x-admin.modal>
            @endforeach
        </div>

        {{-- Modal Tambah Akun Pengguna Baru --}}
        @php $isCreateError = $modalAction === 'create'; @endphp
        <x-admin.modal id="createUserModal"
                       title="Tambah Akun Pengguna"
                       size="md"
                       formId="createUserForm"
                       submitLabel="Simpan Akun">
            <form id="createUserForm" method="POST" action="{{ route('admin.users.store') }}" class="d-flex flex-column gap-3">
                @csrf
                <input type="hidden" name="_modal_action" value="create">

                <div>
                    <label for="createName" class="form-label small fw-medium mb-1">Nama Lengkap <span class="text-danger">*</span></label>
                    <input type="text"
                           id="createName"
                           name="name"
                           class="admin-input w-100 @if($isCreateError) @error('name') is-invalid @enderror @endif"
                           value="{{ $isCreateError ? old('name') : '' }}"
                           required
                           minlength="2"
                           maxlength="255"
                           placeholder="Nama staf atau administrator">
                    @if($isCreateError)
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    @endif
                </div>

                <div>
                    <label for="createEmail" class="form-label small fw-medium mb-1">Email <span class="text-danger">*</span></label>
                    <input type="email"
                           id="createEmail"
                           name="email"
                           class="admin-input w-100 @if($isCreateError) @error('email') is-invalid @enderror @endif"
                           value="{{ $isCreateError ? old('email') : '' }}"
                           required
                           maxlength="255"
                           placeholder="nama@oscarmultimedia.id">
                    @if($isCreateError)
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    @endif
                </div>

                <div>
                    <label for="createPhone" class="form-label small fw-medium mb-1">No. WhatsApp / HP</label>
                    <input type="tel"
                           id="createPhone"
                           name="phone"
                           class="admin-input w-100 @if($isCreateError) @error('phone') is-invalid @enderror @endif"
                           value="{{ $isCreateError ? old('phone') : '' }}"
                           inputmode="numeric"
                           data-digits-only
                           maxlength="15"
                           placeholder="Contoh 081234567890">
                    <div class="form-text" style="font-size: 0.74rem; color: var(--admin-muted);">Kosongkan jika tidak ada. Hanya angka 8 sampai 15 digit.</div>
                    @if($isCreateError)
                        @error('phone')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    @endif
                </div>

                <div>
                    <label for="createRole" class="form-label small fw-medium mb-1">Role <span class="text-danger">*</span></label>
                    @php $createRole = $isCreateError ? old('role', 'staff') : 'staff'; @endphp
                    <select id="createRole"
                            name="role"
                            class="admin-input form-select w-100 @if($isCreateError) @error('role') is-invalid @enderror @endif"
                            required>
                        <option value="staff" @selected($createRole === 'staff')>Staf</option>
                        <option value="admin" @selected($createRole === 'admin')>Admin</option>
                    </select>
                    @if($isCreateError)
                        @error('role')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    @endif
                </div>

                <div>
                    <label for="createPassword" class="form-label small fw-medium mb-1">Kata Sandi <span class="text-danger">*</span></label>
                    <div class="position-relative">
                        <input type="password"
                               id="createPassword"
                               name="password"
                               class="admin-input w-100 pe-5 @if($isCreateError) @error('password') is-invalid @enderror @endif"
                               required
                               minlength="8"
                               autocomplete="new-password"
                               placeholder="Minimal 8 karakter">
                        <button type="button"
                                data-toggle-password
                                data-target="createPassword"
                                class="btn btn-sm position-absolute top-50 end-0 translate-middle-y me-1 border-0 bg-transparent text-muted"
                                aria-label="Tampilkan atau sembunyikan kata sandi"
                                tabindex="-1">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                    @if($isCreateError)
                        @error('password')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    @endif
                </div>

                <div>
                    <label for="createPasswordConfirmation" class="form-label small fw-medium mb-1">Konfirmasi Kata Sandi <span class="text-danger">*</span></label>
                    <div class="position-relative">
                        <input type="password"
                               id="createPasswordConfirmation"
                               name="password_confirmation"
                               class="admin-input w-100 pe-5"
                               required
                               minlength="8"
                               autocomplete="new-password"
                               placeholder="Ulangi kata sandi">
                        <button type="button"
                                data-toggle-password
                                data-target="createPasswordConfirmation"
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
            if (modalAction === 'create') {
                targetModalId = 'createUserModal';
            } else if (modalAction.startsWith('edit_')) {
                targetModalId = 'editUserModal' + modalAction.slice(5);
            } else if (modalAction.startsWith('password_')) {
                targetModalId = 'resetPasswordModal' + modalAction.slice(9);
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
