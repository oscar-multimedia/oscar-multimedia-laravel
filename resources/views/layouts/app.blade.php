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

            // Auto-apply filters via live fetch DOM swap (tanpa reload penuh agar mengetik & backspace mulus)
            document.querySelectorAll('form[data-auto-filter]').forEach(function (form) {
                let debounceTimer = null;
                let activeController = null;
                const card = form.closest('.admin-card') || document;
                const resultsContainer = card.querySelector('[data-filter-results]');
                const modalsContainer = document.querySelector('[data-filter-modals]');

                function buildUrl() {
                    const url = new URL(form.getAttribute('action') || window.location.href, window.location.origin);
                    const params = new URLSearchParams();
                    new FormData(form).forEach(function (val, key) {
                        const str = String(val).trim();
                        if (str !== '') {
                            params.set(key, str);
                        }
                    });
                    url.search = params.toString();
                    return url.toString();
                }

                function syncExportLinks(queryString) {
                    document.querySelectorAll('[data-export-base]').forEach(function (link) {
                        const base = link.getAttribute('data-export-base');
                        if (base) {
                            link.href = queryString ? (base + '?' + queryString) : base;
                        }
                    });
                }

                async function applyFilterUrl(targetUrl, pushState) {
                    if (!resultsContainer) {
                        window.location.href = targetUrl;
                        return;
                    }

                    if (activeController) {
                        activeController.abort();
                    }
                    const controller = new AbortController();
                    activeController = controller;
                    resultsContainer.style.opacity = '0.6';
                    resultsContainer.style.transition = 'opacity 0.12s ease';

                    try {
                        const response = await fetch(targetUrl, {
                            headers: { 'X-Requested-With': 'XMLHttpRequest' },
                            signal: controller.signal
                        });
                        if (!response.ok) throw new Error('HTTP ' + response.status);

                        const html = await response.text();
                        const doc = new DOMParser().parseFromString(html, 'text/html');
                        const nextResults = doc.querySelector('[data-filter-results]');
                        if (!nextResults) {
                            window.location.href = targetUrl;
                            return;
                        }

                        resultsContainer.innerHTML = nextResults.innerHTML;

                        if (modalsContainer) {
                            const nextModals = doc.querySelector('[data-filter-modals]');
                            if (nextModals) {
                                modalsContainer.innerHTML = nextModals.innerHTML;
                                if (typeof window.initAdminProductTypeFields === 'function') {
                                    window.initAdminProductTypeFields(modalsContainer);
                                }
                            }
                        }

                        const parsedUrl = new URL(targetUrl, window.location.origin);
                        const qs = parsedUrl.search.replace(/^\?/, '');
                        syncExportLinks(qs);

                        if (pushState) {
                            window.history.replaceState({}, '', targetUrl);
                        }
                    } catch (err) {
                        if (err.name !== 'AbortError') {
                            window.location.href = targetUrl;
                        }
                    } finally {
                        if (activeController === controller) {
                            resultsContainer.style.opacity = '';
                        }
                    }
                }

                form.addEventListener('submit', function (e) {
                    e.preventDefault();
                    clearTimeout(debounceTimer);
                    applyFilterUrl(buildUrl(), true);
                });

                form.querySelectorAll('select, input[type="date"]').forEach(function (el) {
                    el.addEventListener('change', function () {
                        clearTimeout(debounceTimer);
                        applyFilterUrl(buildUrl(), true);
                    });
                });

                form.querySelectorAll('input[data-debounce]').forEach(function (input) {
                    const delay = parseInt(input.dataset.debounce || '350', 10);
                    input.addEventListener('input', function () {
                        clearTimeout(debounceTimer);
                        debounceTimer = setTimeout(function () {
                            applyFilterUrl(buildUrl(), true);
                        }, delay);
                    });
                });

                form.querySelectorAll('[data-filter-reset]').forEach(function (btn) {
                    btn.addEventListener('click', function (e) {
                        e.preventDefault();
                        clearTimeout(debounceTimer);
                        form.querySelectorAll('input, select').forEach(function (el) {
                            el.value = '';
                        });
                        applyFilterUrl(btn.getAttribute('href') || buildUrl(), true);
                    });
                });

                if (resultsContainer) {
                    resultsContainer.addEventListener('click', function (e) {
                        const pageLink = e.target.closest('.pagination a[href]');
                        if (!pageLink) return;
                        e.preventDefault();
                        applyFilterUrl(pageLink.href, true);
                    });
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
