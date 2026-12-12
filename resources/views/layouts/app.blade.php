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
    <link rel="stylesheet" href="{{ asset('css/custom-select.css') }}">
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

    {{-- Custom Confirmation Modal (Pengganti confirm() bawaan browser) --}}
    <div class="modal fade" id="adminConfirmModal" tabindex="-1" aria-labelledby="adminConfirmTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" style="max-width: 430px;">
            <div class="modal-content admin-modal-content">
                <div class="modal-body admin-modal-body d-flex align-items-start gap-3">
                    <div id="adminConfirmIconWrap" class="admin-confirm-icon-wrap admin-confirm-icon-danger">
                        <i id="adminConfirmIcon" class="bi bi-exclamation-triangle"></i>
                    </div>
                    <div class="min-w-0 flex-grow-1">
                        <h5 class="modal-title fw-semibold mb-1" id="adminConfirmTitle" style="font-size: 0.95rem; color: var(--admin-text);">
                            Konfirmasi Aksi
                        </h5>
                        <p class="mb-0 small" id="adminConfirmMessage" style="color: var(--admin-muted); line-height: 1.5;">
                            Apakah Anda yakin ingin melanjutkan?
                        </p>
                    </div>
                </div>
                <div class="modal-footer admin-modal-footer d-flex justify-content-end gap-2">
                    <button type="button" class="btn-admin-secondary" data-bs-dismiss="modal">
                        <i class="bi bi-x-lg"></i>
                        <span>Batal</span>
                    </button>
                    <button type="button" id="adminConfirmSubmit" class="btn-admin-danger-solid">
                        <i id="adminConfirmSubmitIcon" class="bi bi-check2"></i>
                        <span id="adminConfirmSubmitLabel">Ya, Lanjutkan</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="{{ asset('js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('js/custom-select.js') }}"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const sidebar = document.getElementById('sidebar');
            const mainContent = document.getElementById('mainContent');
            const sidebarToggle = document.getElementById('sidebarToggle');
            const desktopToggle = document.getElementById('sidebarDesktopToggle');
            const sidebarOverlay = document.getElementById('sidebarOverlay');

            let sidebarManualOverride = false;

            function isMobile() {
                return window.innerWidth < 992;
            }

            function syncTabletSidebar() {
                if (sidebarManualOverride || isMobile()) return;
                const isTablet = window.innerWidth >= 992 && window.innerWidth < 1200;
                sidebar.classList.toggle('collapsed', isTablet);
                mainContent.classList.toggle('expanded', isTablet);
            }

            syncTabletSidebar();
            window.addEventListener('resize', syncTabletSidebar);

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
                        sidebarManualOverride = true;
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
                                if (typeof window.initSearchableSelects === 'function') {
                                    window.initSearchableSelects(modalsContainer);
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
                            el.dispatchEvent(new Event('admin:sync-select'));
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

            // Custom Confirmation Modal Handler (untuk hapus data, finalisasi, pembatalan, dan logout)
            const confirmModalEl = document.getElementById('adminConfirmModal');
            if (confirmModalEl && typeof bootstrap !== 'undefined') {
                const confirmModal = new bootstrap.Modal(confirmModalEl);
                const iconWrap = document.getElementById('adminConfirmIconWrap');
                const iconEl = document.getElementById('adminConfirmIcon');
                const titleEl = document.getElementById('adminConfirmTitle');
                const msgEl = document.getElementById('adminConfirmMessage');
                const submitBtn = document.getElementById('adminConfirmSubmit');
                const submitIcon = document.getElementById('adminConfirmSubmitIcon');
                const submitLabel = document.getElementById('adminConfirmSubmitLabel');
                let pendingConfirmForm = null;

                function openConfirmForForm(form, triggerEl) {
                    const src = triggerEl && triggerEl.hasAttribute('data-confirm-message') ? triggerEl : form;
                    const tone = src.getAttribute('data-confirm-tone') || form.getAttribute('data-confirm-tone') || 'danger';
                    const title = src.getAttribute('data-confirm-title') || form.getAttribute('data-confirm-title') || 'Konfirmasi Aksi';
                    const message = src.getAttribute('data-confirm-message') || form.getAttribute('data-confirm-message') || 'Apakah Anda yakin ingin melanjutkan?';
                    const label = src.getAttribute('data-confirm-label') || form.getAttribute('data-confirm-label') || 'Ya, Lanjutkan';
                    const icon = src.getAttribute('data-confirm-icon') || form.getAttribute('data-confirm-icon') || (tone === 'warning' ? 'bi-check2-circle' : 'bi-trash');

                    titleEl.textContent = title;
                    msgEl.textContent = message;
                    submitLabel.textContent = label;
                    iconEl.className = 'bi ' + icon;
                    submitIcon.className = 'bi ' + icon;

                    if (tone === 'warning') {
                        iconWrap.className = 'admin-confirm-icon-wrap admin-confirm-icon-warning';
                        submitBtn.className = 'btn-admin-primary';
                    } else {
                        iconWrap.className = 'admin-confirm-icon-wrap admin-confirm-icon-danger';
                        submitBtn.className = 'btn-admin-danger-solid';
                    }

                    pendingConfirmForm = form;
                    confirmModal.show();
                }

                document.addEventListener('submit', function (e) {
                    const form = e.target;
                    if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-confirm')) return;
                    if (form.dataset.confirmed === '1') {
                        delete form.dataset.confirmed;
                        return;
                    }
                    e.preventDefault();
                    openConfirmForForm(form, e.submitter || form);
                });

                document.addEventListener('click', function (e) {
                    const trigger = e.target.closest('[data-confirm-form]');
                    if (!trigger) return;
                    e.preventDefault();
                    const formId = trigger.getAttribute('data-confirm-form');
                    const targetForm = formId ? document.getElementById(formId) : null;
                    if (targetForm) {
                        openConfirmForForm(targetForm, trigger);
                    }
                });

                submitBtn.addEventListener('click', function () {
                    if (!pendingConfirmForm) return;
                    const formToSubmit = pendingConfirmForm;
                    pendingConfirmForm = null;
                    formToSubmit.dataset.confirmed = '1';
                    confirmModal.hide();
                    formToSubmit.submit();
                });

                confirmModalEl.addEventListener('hidden.bs.modal', function () {
                    pendingConfirmForm = null;
                });
            }

            // Global Client-Side Input Guards (anti-minus pada angka & angka saja pada No. WA/HP)
            document.addEventListener('keydown', function (e) {
                const target = e.target;
                if (!(target instanceof HTMLInputElement)) return;

                if (target.type === 'number' && target.min !== '' && Number(target.min) >= 0) {
                    if (['-', '+', 'e', 'E'].includes(e.key)) {
                        e.preventDefault();
                    }
                }
            });

            document.addEventListener('input', function (e) {
                const target = e.target;
                if (!(target instanceof HTMLInputElement)) return;

                if (target.hasAttribute('data-digits-only')) {
                    const cleaned = target.value.replace(/\D+/g, '');
                    if (target.value !== cleaned) {
                        target.value = cleaned;
                    }
                    if (cleaned.length > 0 && (cleaned.length < 8 || cleaned.length > 15)) {
                        target.setCustomValidity('No. WhatsApp / HP harus berupa angka saja (8–15 digit).');
                    } else {
                        target.setCustomValidity('');
                    }
                }

                if (target.type === 'number' && target.min !== '' && Number(target.min) >= 0 && target.value !== '') {
                    const num = Number(target.value);
                    if (!Number.isNaN(num) && num < Number(target.min)) {
                        target.value = target.min;
                    }
                }
            });

            const firstInvalid = document.querySelector('.is-invalid');
            if (firstInvalid && !firstInvalid.closest('.modal')) {
                firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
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
