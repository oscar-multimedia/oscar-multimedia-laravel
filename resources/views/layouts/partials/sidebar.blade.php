<aside class="admin-sidebar" id="sidebar">
    {{-- Brand --}}
    <div class="sidebar-brand">
        <a href="{{ route('dashboard') }}" class="d-flex align-items-center gap-2 text-decoration-none min-w-0">
            <span class="sidebar-brand-mark">OM</span>
            <span class="sidebar-brand-title fw-semibold text-truncate" style="color: var(--admin-text); font-size: 0.875rem;">
                Oscar Multimedia
            </span>
        </a>
        <button type="button" id="sidebarDesktopToggle" class="btn btn-sm p-1 border-0 text-secondary" title="Toggle Sidebar" aria-label="Toggle Sidebar">
            <i class="bi bi-layout-sidebar-inset"></i>
        </button>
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

        <div>
            <div class="sidebar-section-label">Operasional</div>
            <div class="d-flex flex-column gap-1">
                <a href="{{ route('admin.orders.index') }}" title="Pesanan" class="admin-nav-link {{ request()->routeIs('admin.orders.*') ? 'active' : '' }}">
                    <div class="admin-nav-inner">
                        <i class="bi bi-receipt"></i>
                        <span class="sidebar-text">Pesanan</span>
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

    {{-- User & Logout Footer --}}
    <div class="sidebar-footer">
        <div class="d-flex align-items-center justify-content-between gap-2 mb-2 sidebar-user-meta">
            <div class="min-w-0">
                <div class="fw-semibold text-truncate" style="font-size: 0.8rem; color: var(--admin-text);">
                    {{ Auth::check() ? Auth::user()->name : 'Admin' }}
                </div>
                <div class="text-truncate" style="font-size: 0.72rem; color: var(--admin-muted);">
                    {{ Auth::check() ? Auth::user()->email : '' }}
                </div>
            </div>
            @if(Auth::check())
                <span class="admin-badge admin-badge-neutral text-capitalize sidebar-badge">{{ Auth::user()->role ?? 'admin' }}</span>
            @endif
        </div>

        <a href="#" title="Logout" onclick="event.preventDefault(); document.getElementById('logout-form').submit();" class="admin-nav-link" style="color: var(--admin-danger-text);">
            <div class="admin-nav-inner">
                <i class="bi bi-box-arrow-left"></i>
                <span class="sidebar-text">Logout</span>
            </div>
        </a>
        <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
            @csrf
        </form>
    </div>
</aside>
