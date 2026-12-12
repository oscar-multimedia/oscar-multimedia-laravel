/**
 * Custom Select Enhancer (seragam di Admin & Storefront; tambahkan data-searchable-select untuk fitur cari)
 */
(function () {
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
                trigger.classList.toggle('is-invalid', select.classList.contains('is-invalid'));
                const opt = select.options[select.selectedIndex];
                const text = opt ? opt.textContent.trim() : '';
                labelSpan.textContent = text || '-- Pilih --';
                if (opt && opt.disabled) {
                    labelSpan.style.color = '#A39B90';
                } else {
                    labelSpan.style.color = select.disabled ? 'var(--admin-muted, #6E665E)' : 'var(--admin-text, #252321)';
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

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            window.initAdminSelects(document);
        });
    } else {
        window.initAdminSelects(document);
    }
})();
