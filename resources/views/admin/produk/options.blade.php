@extends('layouts.app')

@section('title', 'Opsi Produk ' . $produk->nama_produk)

@section('content')
    <x-admin.page-header
        :title="'Opsi Order ' . $produk->nama_produk"
        subtitle="Atur pilihan varian (bahan, ukuran, laminasi, cutting) dan apakah produk membutuhkan upload desain di modal order"
        :backUrl="route('admin.produk.index')" />

    @if($errors->any())
        <div class="alert alert-danger py-2 small mb-3">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @php
        $initialGroups = old('groups');
        if (!is_array($initialGroups)) {
            $initialGroups = $produk->optionGroups->map(fn($g) => [
                'name' => $g->name,
                'is_required' => $g->is_required,
                'price_basis' => $g->priceBasis(),
                'values' => $g->values->map(fn($v) => [
                    'label' => $v->label,
                    'price_delta' => $v->price_delta,
                ])->values()->all(),
            ])->values()->all();
        }
    @endphp

    <form method="POST" action="{{ route('admin.produk.options.update', $produk) }}" id="productOptionsForm">
        @csrf
        @method('PUT')

        <x-admin.card class="mb-3">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div>
                    <div class="fw-semibold" style="color: var(--admin-text);">Panel Upload Desain pada Modal Order</div>
                    <div class="small" style="color: var(--admin-muted);">
                        Aktifkan untuk jasa cetak/desain agar pembeli dapat mengunggah file atau link desain. Matikan untuk barang fisik atau servis tanpa desain.
                    </div>
                </div>
                <div class="form-check form-switch m-0">
                    <input type="hidden" name="needs_design" value="0">
                    <input class="form-check-input" type="checkbox" role="switch" id="needsDesignSwitch" name="needs_design" value="1" @checked(old('needs_design', $produk->needs_design))>
                    <label class="form-check-label small fw-semibold" for="needsDesignSwitch">Butuh Upload Desain</label>
                </div>
            </div>
        </x-admin.card>

        <x-admin.card>
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 pb-2 border-bottom" style="border-color: var(--admin-divider) !important;">
                <div>
                    <h2 class="h6 fw-semibold mb-0" style="color: var(--admin-text);">
                        <i class="bi bi-sliders me-1" style="color: var(--admin-gold-text);"></i>Grup Pilihan Produk
                    </h2>
                    <div class="small" style="color: var(--admin-muted);">
                        Harga dasar item saat ini <strong class="tabular-nums">Rp {{ number_format($produk->harga, 0, ',', '.') }}</strong>. Tambahan harga pada opsi akan dijumlahkan otomatis.
                    </div>
                </div>
                <button type="button" id="addGroupBtn" class="btn-admin-secondary btn-admin-sm">
                    <i class="bi bi-plus-lg"></i>
                    <span>Tambah Grup Opsi</span>
                </button>
            </div>

            <div id="optionGroupsContainer" class="d-flex flex-column gap-3"></div>

            <div id="emptyGroupsState" class="text-center py-4 small d-none" style="color: var(--admin-muted); background-color: var(--admin-bg); border-radius: 10px; border: 1px dashed var(--admin-border);">
                Belum ada grup opsi. Klik <strong>Tambah Grup Opsi</strong> jika produk ini memiliki pilihan bahan, ukuran, laminasi, atau finishing.
            </div>

            <div class="d-flex flex-wrap justify-content-end gap-2 mt-4 pt-3 border-top" style="border-color: var(--admin-divider) !important;">
                <a href="{{ route('admin.produk.index') }}" class="btn-admin-secondary">
                    <i class="bi bi-arrow-left"></i>
                    <span>Kembali</span>
                </a>
                <button type="submit" class="btn-admin-primary">
                    <i class="bi bi-check2-circle"></i>
                    <span>Simpan Pengaturan Opsi</span>
                </button>
            </div>
        </x-admin.card>
    </form>

    <script type="application/json" id="initialOptionGroupsJson">@json($initialGroups)</script>
@endsection

@push('scripts')
<script>
    (function () {
        const container = document.getElementById('optionGroupsContainer');
        const emptyState = document.getElementById('emptyGroupsState');
        const addGroupBtn = document.getElementById('addGroupBtn');
        const seedEl = document.getElementById('initialOptionGroupsJson');

        if (!container || !addGroupBtn) return;

        let groups = [];
        try {
            const parsed = JSON.parse(seedEl ? seedEl.textContent : '[]');
            if (Array.isArray(parsed)) groups = parsed;
        } catch (_) {
            groups = [];
        }

        function escapeAttr(val) {
            return String(val ?? '')
                .replace(/&/g, '&amp;')
                .replace(/"/g, '&quot;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;');
        }

        function syncEmptyState() {
            const hasGroups = container.children.length > 0;
            if (emptyState) emptyState.classList.toggle('d-none', hasGroups);
        }

        function reindexNames() {
            Array.from(container.children).forEach((groupEl, gIdx) => {
                const nameInput = groupEl.querySelector('.js-group-name');
                const basisSelect = groupEl.querySelector('.js-group-price-basis');
                const reqCheckbox = groupEl.querySelector('.js-group-required');
                const reqHidden = groupEl.querySelector('.js-group-required-hidden');
                if (nameInput) nameInput.name = `groups[${gIdx}][name]`;
                if (basisSelect) basisSelect.name = `groups[${gIdx}][price_basis]`;
                if (reqHidden) reqHidden.name = `groups[${gIdx}][is_required]`;
                if (reqCheckbox) {
                    reqCheckbox.name = `groups[${gIdx}][is_required]`;
                    reqCheckbox.id = `groupReq-${gIdx}`;
                    const label = groupEl.querySelector('.js-group-required-label');
                    if (label) label.setAttribute('for', `groupReq-${gIdx}`);
                }

                const rows = groupEl.querySelectorAll('.js-value-row');
                rows.forEach((rowEl, vIdx) => {
                    const labelInput = rowEl.querySelector('.js-value-label');
                    const deltaInput = rowEl.querySelector('.js-value-delta');
                    if (labelInput) labelInput.name = `groups[${gIdx}][values][${vIdx}][label]`;
                    if (deltaInput) deltaInput.name = `groups[${gIdx}][values][${vIdx}][price_delta]`;
                });
            });
            syncEmptyState();
        }

        function createValueRow(val) {
            const row = document.createElement('div');
            row.className = 'row g-2 align-items-center js-value-row';
            row.innerHTML = `
                <div class="col-12 col-sm-6">
                    <input type="text" class="admin-input w-100 js-value-label" maxlength="100" required
                           placeholder="Nama pilihan (mis. Vinyl Glossy / 10R)" value="${escapeAttr(val.label || '')}">
                </div>
                <div class="col-8 col-sm-4">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text" style="background-color: var(--admin-bg); border-color: var(--admin-border);">+Rp</span>
                        <input type="number" class="admin-input tabular-nums form-control js-value-delta" min="0" max="1000000000"
                               value="${escapeAttr(val.price_delta ?? 0)}" placeholder="0">
                    </div>
                </div>
                <div class="col-4 col-sm-2 text-end">
                    <button type="button" class="btn-admin-danger btn-admin-sm js-remove-value" title="Hapus Pilihan">
                        <i class="bi bi-trash"></i>
                        <span class="d-none d-xl-inline">Hapus</span>
                    </button>
                </div>
            `;
            row.querySelector('.js-remove-value').addEventListener('click', function () {
                const list = row.parentElement;
                if (list && list.querySelectorAll('.js-value-row').length > 1) {
                    row.remove();
                    reindexNames();
                }
            });
            return row;
        }

        function createGroupCard(group) {
            const card = document.createElement('div');
            card.className = 'p-3 rounded-3 border';
            card.style.backgroundColor = 'var(--admin-bg)';
            card.style.borderColor = 'var(--admin-border)';

            const checked = group.is_required === undefined ? true : Boolean(group.is_required);
            const priceBasis = group.price_basis || 'per_unit';
            card.innerHTML = `
                <div class="row g-2 align-items-center mb-3">
                    <div class="col-12 col-md-4">
                        <label class="form-label small fw-medium mb-1">Nama Grup Opsi *</label>
                        <input type="text" class="admin-input w-100 js-group-name" minlength="2" maxlength="100" required
                               placeholder="Contoh Bahan / Ukuran Bingkai / Laminasi" value="${escapeAttr(group.name || '')}">
                    </div>
                    <div class="col-12 col-md-4">
                        <label class="form-label small fw-medium mb-1">Basis Tambahan Harga</label>
                        <select class="admin-input form-select w-100 js-group-price-basis">
                            <option value="per_unit" ${priceBasis === 'per_unit' ? 'selected' : ''}>Per Item / Unit</option>
                            <option value="per_measure" ${priceBasis === 'per_measure' ? 'selected' : ''}>Per m2 / Per Halaman</option>
                            <option value="per_order" ${priceBasis === 'per_order' ? 'selected' : ''}>Sekali Bayar per Pesanan</option>
                        </select>
                    </div>
                    <div class="col-6 col-md-2 d-flex align-items-end pt-md-4">
                        <div class="form-check">
                            <input type="hidden" class="js-group-required-hidden" value="0">
                            <input type="checkbox" class="form-check-input js-group-required" value="1" ${checked ? 'checked' : ''}>
                            <label class="form-check-label small fw-medium js-group-required-label">Wajib</label>
                        </div>
                    </div>
                    <div class="col-6 col-md-2 text-end pt-md-3">
                        <button type="button" class="btn-admin-danger btn-admin-sm js-remove-group">
                            <i class="bi bi-x-circle"></i>
                            <span>Hapus Grup</span>
                        </button>
                    </div>
                </div>
                <div class="bg-white p-3 rounded-3 border" style="border-color: var(--admin-border) !important;">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="small fw-semibold" style="color: var(--admin-muted);">Daftar Pilihan &amp; Tambahan Harga</span>
                        <button type="button" class="btn-admin-secondary btn-admin-sm js-add-value">
                            <i class="bi bi-plus-lg"></i>
                            <span>Tambah Pilihan</span>
                        </button>
                    </div>
                    <div class="d-flex flex-column gap-2 js-values-list"></div>
                </div>
            `;

            const valuesList = card.querySelector('.js-values-list');
            const initialVals = Array.isArray(group.values) && group.values.length > 0
                ? group.values
                : [{ label: '', price_delta: 0 }];
            initialVals.forEach((v) => valuesList.appendChild(createValueRow(v)));

            card.querySelector('.js-add-value').addEventListener('click', function () {
                valuesList.appendChild(createValueRow({ label: '', price_delta: 0 }));
                reindexNames();
            });

            card.querySelector('.js-remove-group').addEventListener('click', function () {
                card.remove();
                reindexNames();
            });

            return card;
        }

        groups.forEach((g) => container.appendChild(createGroupCard(g)));
        reindexNames();

        addGroupBtn.addEventListener('click', function () {
            const newCard = createGroupCard({ name: '', is_required: true, price_basis: 'per_unit', values: [{ label: '', price_delta: 0 }] });
            container.appendChild(newCard);
            reindexNames();
            if (typeof window.initAdminSelects === 'function') {
                window.initAdminSelects(newCard);
            }
        });
    })();
</script>
@endpush
