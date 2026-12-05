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

            // Custom Select Enhancer (semua dropdown memakai desain seragam; tambah data-searchable-select jika perlu kolom pencarian)
            let activeSearchMenuClose = null;

            window.initAdminSelects = function (root) {
                (root || document).querySelectorAll('select.form-select:not([data-native-select]), select[data-searchable-select]:not([data-native-select])').forEach(function (select) {
                    if (select.dataset.ssInitialized) return;
                    select.dataset.ssInitialized = '1';

                    const hasSearch = select.hasAttribute('data-searchable-select');

                    const wrap = document.createElement('div');
                    wrap.className = 'admin-ss-wrap';
                    select.parentNode.insertBefore(wrap, select);
                    wrap.appendChild(select);
                    select.classList.add('admin-ss-native');
                    select.setAttribute('tabindex', '-1');

                    const trigger = document.createElement('button');
                    trigger.type = 'button';
                    trigger.className = 'admin-input admin-ss-trigger';
                    trigger.setAttribute('aria-expanded', 'false');
                    trigger.disabled = select.disabled;

                    const labelSpan = document.createElement('span');
                    labelSpan.className = 'admin-ss-trigger-label';
                    const caret = document.createElement('i');
                    caret.className = 'bi bi-chevron-down admin-ss-trigger-caret';
                    trigger.appendChild(labelSpan);
                    trigger.appendChild(caret);
                    wrap.appendChild(trigger);

                    const menu = document.createElement('div');
                    menu.className = 'admin-ss-menu';

                    let searchInput = null;
                    if (hasSearch) {
                        const searchWrap = document.createElement('div');
                        searchWrap.className = 'admin-ss-search-wrap';
                        const searchIcon = document.createElement('i');
                        searchIcon.className = 'bi bi-search admin-ss-search-icon';
                        searchInput = document.createElement('input');
                        searchInput.type = 'text';
                        searchInput.className = 'admin-input admin-ss-search-input';
                        searchInput.placeholder = select.dataset.searchPlaceholder || 'Cari pilihan...';
                        searchInput.autocomplete = 'off';
                        searchWrap.appendChild(searchIcon);
                        searchWrap.appendChild(searchInput);
                        menu.appendChild(searchWrap);
                    }

                    const list = document.createElement('div');
                    list.className = 'admin-ss-list';
                    menu.appendChild(list);

                    const hostContainer = select.closest('.modal') || document.body;
                    hostContainer.appendChild(menu);

                    function syncTriggerLabel() {
                        trigger.disabled = select.disabled;
                        const opt = select.options[select.selectedIndex];
                        const text = opt ? opt.textContent.trim() : '';
                        labelSpan.textContent = text || '-- Pilih --';
                        if (opt && opt.disabled) {
                            labelSpan.style.color = '#A39B90';
                        } else {
                            labelSpan.style.color = select.disabled ? 'var(--admin-muted)' : 'var(--admin-text)';
                        }
                    }

                    function renderOptions(query) {
                        const q = (query || '').trim().toLowerCase();
                        list.innerHTML = '';
                        let count = 0;

                        Array.from(select.options).forEach(function (opt) {
                            if (opt.disabled) return;
                            const label = opt.textContent.trim();
                            if (q && !label.toLowerCase().includes(q)) return;

                            count++;
                            const itemBtn = document.createElement('button');
                            itemBtn.type = 'button';
                            itemBtn.className = 'admin-ss-option' + (opt.value === select.value ? ' active' : '');
                            itemBtn.dataset.value = opt.value;

                            const textEl = document.createElement('span');
                            textEl.textContent = label;
                            itemBtn.appendChild(textEl);

                            if (opt.value === select.value) {
                                const check = document.createElement('i');
                                check.className = 'bi bi-check2';
                                itemBtn.appendChild(check);
                            }

                            itemBtn.addEventListener('click', function () {
                                const changed = select.value !== opt.value;
                                select.value = opt.value;
                                syncTriggerLabel();
                                closeMenu();
                                if (changed) {
                                    select.dispatchEvent(new Event('change', { bubbles: true }));
                                }
                            });
                            list.appendChild(itemBtn);
                        });

                        if (count === 0) {
                            const empty = document.createElement('div');
                            empty.className = 'admin-ss-empty';
                            empty.textContent = 'Tidak ada hasil yang cocok.';
                            list.appendChild(empty);
                        }
                    }

                    function positionMenu() {
                        const rect = trigger.getBoundingClientRect();
                        const spaceBelow = window.innerHeight - rect.bottom;
                        const spaceAbove = rect.top;
                        const minW = hasSearch ? 220 : 160;
                        menu.style.left = rect.left + 'px';
                        menu.style.width = Math.max(rect.width, minW) + 'px';
                        menu.style.maxWidth = 'calc(100vw - 1.5rem)';

                        if (spaceBelow >= 220 || spaceBelow >= spaceAbove) {
                            menu.style.top = (rect.bottom + 4) + 'px';
                            menu.style.bottom = 'auto';
                        } else {
                            menu.style.top = 'auto';
                            menu.style.bottom = (window.innerHeight - rect.top + 4) + 'px';
                        }
                    }

                    function closeMenu() {
                        if (!menu.classList.contains('show')) return;
                        menu.classList.remove('show');
                        trigger.setAttribute('aria-expanded', 'false');
                        if (activeSearchMenuClose === closeMenu) {
                            activeSearchMenuClose = null;
                        }
                    }

                    function openMenu() {
                        if (select.disabled) return;
                        if (activeSearchMenuClose && activeSearchMenuClose !== closeMenu) {
                            activeSearchMenuClose();
                        }
                        if (searchInput) searchInput.value = '';
                        renderOptions('');
                        menu.classList.add('show');
                        positionMenu();
                        trigger.setAttribute('aria-expanded', 'true');
                        activeSearchMenuClose = closeMenu;
                        setTimeout(function () {
                            if (searchInput) {
                                searchInput.focus();
                            } else {
                                const focusTarget = list.querySelector('.admin-ss-option.active') || list.querySelector('.admin-ss-option');
                                if (focusTarget) focusTarget.focus();
                            }
                        }, 10);
                    }

                    trigger.addEventListener('click', function (e) {
                        e.stopPropagation();
                        if (menu.classList.contains('show')) {
                            closeMenu();
                        } else {
                            openMenu();
                        }
                    });

                    trigger.addEventListener('keydown', function (e) {
                        if (e.key === 'Escape') closeMenu();
                    });

                    if (searchInput) {
                        searchInput.addEventListener('input', function () {
                            renderOptions(searchInput.value);
                        });

                        searchInput.addEventListener('keydown', function (e) {
                            if (e.key === 'Escape') {
                                closeMenu();
                                trigger.focus();
                            } else if (e.key === 'Enter') {
                                e.preventDefault();
                                const firstOpt = list.querySelector('.admin-ss-option');
                                if (firstOpt) firstOpt.click();
                            } else if (e.key === 'ArrowDown') {
                                e.preventDefault();
                                const firstOpt = list.querySelector('.admin-ss-option');
                                if (firstOpt) firstOpt.focus();
                            }
                        });
                    }

                    list.addEventListener('keydown', function (e) {
                        const opts = Array.from(list.querySelectorAll('.admin-ss-option'));
                        const idx = opts.indexOf(document.activeElement);
                        if (e.key === 'Escape') {
                            closeMenu();
                            trigger.focus();
                        } else if (e.key === 'ArrowDown') {
                            e.preventDefault();
                            if (opts.length) opts[(idx + 1) % opts.length].focus();
                        } else if (e.key === 'ArrowUp') {
                            e.preventDefault();
                            if (idx <= 0 && searchInput) {
                                searchInput.focus();
                            } else if (opts.length) {
                                opts[(idx - 1 + opts.length) % opts.length].focus();
                            }
                        }
                    });

                    document.addEventListener('click', function (e) {
                        if (!wrap.contains(e.target) && !menu.contains(e.target)) {
                            closeMenu();
                        }
                    });

                    window.addEventListener('resize', function () {
                        if (menu.classList.contains('show')) positionMenu();
                    });

                    window.addEventListener('scroll', function (e) {
                        if (menu.classList.contains('show') && !menu.contains(e.target)) {
                            positionMenu();
                        }
                    }, true);

                    select.addEventListener('change', syncTriggerLabel);
                    select.addEventListener('admin:sync-select', syncTriggerLabel);

                    syncTriggerLabel();
                });
            };

            window.initSearchableSelects = window.initAdminSelects;
            window.initAdminSelects(document);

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
