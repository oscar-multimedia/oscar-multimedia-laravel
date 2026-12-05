<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Oscar Multimedia | @yield('title', 'Admin')</title>
    @php $profileData = \App\Models\Profile::first(); @endphp
    @if($profileData && $profileData->logo)
        <link rel="icon" href="{{ cloudinary_url($profileData->logo) }}">
    @else
        <link rel="icon" href="{{ asset('logo_oscar_old.ico') }}">
    @endif
    <meta name="viewport" content="width=device-width, initial-scale=1">

    {{-- Self-hosted Bootstrap 5 & Icons + Admin Warm Alabaster Theme --}}
    <link rel="stylesheet" href="{{ asset('css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin-theme.css') }}">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    @stack('styles')
</head>
<body class="admin-body">

    {{-- Overlay untuk sidebar mobile --}}
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    {{-- Sidebar --}}
    @include('layouts.partials.sidebar')

    {{-- Main Workspace (Tanpa Topbar di Desktop) --}}
    <div class="admin-main" id="mainContent">
        <div class="d-lg-none px-3 pt-3 d-flex align-items-center justify-content-between">
            <button type="button" class="btn-admin-secondary btn-admin-sm" id="sidebarToggle" aria-label="Buka Menu">
                <i class="bi bi-list fs-6"></i>
                <span>Menu</span>
            </button>
            <span class="small fw-semibold" style="color: var(--admin-muted);">
                {{ Auth::check() ? Auth::user()->name : 'Admin' }}
            </span>
        </div>

        <main class="admin-content-shell">
            @yield('content')
        </main>
    </div>

    <script src="{{ asset('js/bootstrap.bundle.min.js') }}"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const sidebar = document.getElementById('sidebar');
            const mainContent = document.getElementById('mainContent');
            const sidebarToggle = document.getElementById('sidebarToggle');
            const desktopToggle = document.getElementById('sidebarDesktopToggle');
            const sidebarOverlay = document.getElementById('sidebarOverlay');

            function isMobile() {
                return window.innerWidth < 992;
            }

            function closeMobileSidebar() {
                sidebar.classList.remove('show');
                sidebarOverlay.classList.remove('show');
            }

            if (sidebarToggle) {
                sidebarToggle.addEventListener('click', function (e) {
                    e.stopPropagation();
                    sidebar.classList.toggle('show');
                    sidebarOverlay.classList.toggle('show');
                });
            }

            if (desktopToggle) {
                desktopToggle.addEventListener('click', function () {
                    if (isMobile()) {
                        closeMobileSidebar();
                    } else {
                        sidebar.classList.toggle('collapsed');
                        mainContent.classList.toggle('expanded');
                    }
                });
            }

            if (sidebarOverlay) {
                sidebarOverlay.addEventListener('click', closeMobileSidebar);
            }

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && isMobile() && sidebar.classList.contains('show')) {
                    closeMobileSidebar();
                }
            });
        });

        @if (session('success'))
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: @json(session('success')),
                showConfirmButton: false,
                timer: 2800,
                timerProgressBar: true
            });
        @endif

        @if (session('error'))
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'error',
                title: @json(session('error')),
                showConfirmButton: false,
                timer: 3200,
                timerProgressBar: true
            });
        @endif
    </script>
    @stack('scripts')
</body>
</html>
