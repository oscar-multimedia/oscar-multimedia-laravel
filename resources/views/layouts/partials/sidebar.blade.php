<aside class="admin-sidebar" id="sidebar">
    {{-- Floating Toggle Button di sisi kanan tepi sidebar (Desktop) --}}
    <button type="button" id="sidebarDesktopToggle" class="sidebar-floating-toggle" title="Buka / Tutup Sidebar" aria-label="Buka atau Tutup Sidebar">
        <i class="bi bi-chevron-left"></i>
    </button>

    {{-- Brand --}}
    @php
        $sidebarLogoUrl = !empty($profileData?->logo)
            ? cloudinary_url($profileData->logo, 'w_160,h_160,c_limit,f_webp,q_auto:eco')
            : asset('logo_oscar_old.png');
    @endphp
    <div class="sidebar-brand">
        <a href="{{ route('dashboard') }}" class="d-flex align-items-center gap-2 text-decoration-none min-w-0" title="Oscar Multimedia">
            <img src="{{ $sidebarLogoUrl }}"
                 alt="Oscar Multimedia"
                 class="sidebar-brand-logo">
            <div class="sidebar-brand-title min-w-0">
                <div class="fw-bold text-truncate" style="color: var(--admin-text); font-size: 0.875rem; line-height: 1.2;">
                    Oscar Multimedia
                </div>
                <div class="text-truncate" style="color: var(--admin-muted); font-size: 0.7rem; line-height: 1.2; margin-top: 1px;">
                    Admin Panel
                </div>
            </div>
        </a>
    </div>

    {{-- Menu Utama --}}
    <div class="flex-grow-1 overflow-auto px-2 py-3 d-flex flex-column gap-4">
        <div>
            <div class="sidebar-section-label">Ringkasan</div>
            <a href="{{ route('dashboard') }}" title="Dashboard" class="admin-nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <div class="admin-nav-inner">
                    <i class="bi bi-house-door"></i>
                    <span class="sidebar-text">Dashboard</span>
                </div>
            </a>
        </div>

        @php
            try {
                $pendingProofCount = \App\Models\OrderPaymentProof::where('status', 'pending')->count();
            } catch (\Throwable) {
                $pendingProofCount = 0;
            }
        @endphp

        <div>
            <div class="sidebar-section-label">Operasional</div>
            <div class="d-flex flex-column gap-1">
                <a href="{{ route('admin.orders.index') }}" title="Pesanan" class="admin-nav-link {{ request()->routeIs('admin.orders.*') ? 'active' : '' }}">
                    <div class="admin-nav-inner">
                        <i class="bi bi-receipt"></i>
                        <span class="sidebar-text">Pesanan</span>
                    </div>
                    @if($pendingProofCount > 0)
                        <span class="admin-badge admin-badge-danger ms-auto sidebar-badge" style="font-size: 0.68rem; padding: 0.1rem 0.42rem;">{{ $pendingProofCount }}</span>
                    @endif
                </a>
                <a href="{{ route('admin.users.index') }}" title="Pelanggan & Pengguna" class="admin-nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
                    <div class="admin-nav-inner">
                        <i class="bi bi-people"></i>
                        <span class="sidebar-text">Pelanggan &amp; Pengguna</span>
                    </div>
                </a>
                <a href="{{ route('admin.stock-movements.index') }}" title="Kartu Stok" class="admin-nav-link {{ request()->routeIs('admin.stock-movements.*') ? 'active' : '' }}">
                    <div class="admin-nav-inner">
                        <i class="bi bi-arrow-left-right"></i>
                        <span class="sidebar-text">Kartu Stok</span>
                    </div>
                </a>
                <a href="{{ route('admin.stock-opnames.index') }}" title="Stock Opname" class="admin-nav-link {{ request()->routeIs('admin.stock-opnames.*') ? 'active' : '' }}">
                    <div class="admin-nav-inner">
                        <i class="bi bi-clipboard-check"></i>
                        <span class="sidebar-text">Stock Opname</span>
                    </div>
                </a>
            </div>
        </div>

        <div>
            <div class="sidebar-section-label">Katalog &amp; Konten</div>
            <div class="d-flex flex-column gap-1">
                <a href="{{ route('admin.kategori.index') }}" title="Kategori Produk" class="admin-nav-link {{ request()->routeIs('admin.kategori.*') ? 'active' : '' }}">
                    <div class="admin-nav-inner">
                        <i class="bi bi-boxes"></i>
                        <span class="sidebar-text">Kategori Produk</span>
                    </div>
                </a>
                <a href="{{ route('admin.produk.index') }}" title="Produk & Jasa" class="admin-nav-link {{ request()->routeIs('admin.produk.*') ? 'active' : '' }}">
                    <div class="admin-nav-inner">
                        <i class="bi bi-box-seam"></i>
                        <span class="sidebar-text">Produk &amp; Jasa</span>
                    </div>
                </a>
                <a href="{{ route('admin.popup.index') }}" title="Popups" class="admin-nav-link {{ request()->routeIs('admin.popup.*') ? 'active' : '' }}">
                    <div class="admin-nav-inner">
                        <i class="bi bi-bell"></i>
                        <span class="sidebar-text">Popups</span>
                    </div>
                </a>
            </div>
        </div>

        <div>
            <div class="sidebar-section-label">Pengaturan</div>
            <div class="d-flex flex-column gap-1">
                <a href="{{ route('admin.shipping.index') }}" title="Ongkos Kirim" class="admin-nav-link {{ request()->routeIs('admin.shipping.*') ? 'active' : '' }}">
                    <div class="admin-nav-inner">
                        <i class="bi bi-truck"></i>
                        <span class="sidebar-text">Ongkos Kirim</span>
                    </div>
                </a>
                <a href="{{ route('admin.kontak.index') }}" title="Kontak" class="admin-nav-link {{ request()->routeIs('admin.kontak.*') ? 'active' : '' }}">
                    <div class="admin-nav-inner">
                        <i class="bi bi-telephone"></i>
                        <span class="sidebar-text">Kontak</span>
                    </div>
                </a>
                <a href="{{ route('admin.profile.index') }}" title="Profile" class="admin-nav-link {{ request()->routeIs('admin.profile.*') ? 'active' : '' }}">
                    <div class="admin-nav-inner">
                        <i class="bi bi-building-gear"></i>
                        <span class="sidebar-text">Profile</span>
                    </div>
                </a>
            </div>
        </div>
    </div>

    {{-- User & Logout Sejajar di Footer --}}
    <div class="sidebar-footer">
        <div class="min-w-0 flex-grow-1 sidebar-user-meta">
            <div class="d-flex align-items-center gap-1">
                <span class="fw-semibold text-truncate" style="font-size: 0.8rem; color: var(--admin-text);">
                    {{ Auth::check() ? Auth::user()->name : 'Admin' }}
                </span>
                @if(Auth::check())
                    <span class="admin-badge admin-badge-neutral text-capitalize sidebar-badge" style="font-size: 0.68rem; padding: 0.1rem 0.4rem;">{{ Auth::user()->role ?? 'admin' }}</span>
                @endif
            </div>
            <div class="text-truncate" style="font-size: 0.72rem; color: var(--admin-muted);">
                {{ Auth::check() ? Auth::user()->email : '' }}
            </div>
        </div>

        <a href="#" title="Logout" aria-label="Logout"
           data-confirm-form="logout-form"
           data-confirm-title="Konfirmasi Logout"
           data-confirm-message="Apakah Anda yakin ingin keluar dari panel admin?"
           data-confirm-label="Ya, Logout"
           data-confirm-icon="bi-box-arrow-right"
           data-confirm-tone="danger"
           class="sidebar-logout-btn">
            <i class="bi bi-box-arrow-right fs-6"></i>
        </a>
        <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
            @csrf
        </form>
    </div>
</aside>
