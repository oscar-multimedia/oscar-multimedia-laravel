@extends('layouts.app')

@section('title', 'Stock Opname')

@section('content')
    <x-admin.page-header title="Stock Opname Barang Fisik" subtitle="Rekonsiliasi stok fisik gudang dengan saldo stok sistem" />

    @if($errors->any())
        <div class="alert alert-danger border-0 shadow-none small mb-3">{{ $errors->first() }}</div>
    @endif

    <x-admin.card title="Mulai Sesi Stock Opname Baru" class="mb-4">
        <form action="{{ route('admin.stock-opnames.store') }}" method="POST" class="row g-2 align-items-end">
            @csrf
            <div class="col-12 col-sm-6 col-lg-3 col-xl-2">
                <label class="form-label small fw-medium mb-1">Tanggal</label>
                <input type="date" name="opname_date" class="admin-input w-100" value="{{ date('Y-m-d') }}" required>
            </div>
            <div class="col-12 col-sm-6 col-lg-3 col-xl-2">
                <label class="form-label small fw-medium mb-1">Cakupan</label>
                <select name="scope" id="opnameScopeSelect" class="admin-input form-select w-100">
                    <option value="full">Full (Semua Barang)</option>
                    <option value="partial">Parsial (Per Kategori)</option>
                </select>
            </div>
            <div class="col-12 col-sm-6 col-lg-3" id="partialCategoryBox" style="display: none;">
                <label class="form-label small fw-medium mb-1">Filter Kategori</label>
                <select name="kategori_id" id="opnameCategorySelect" data-searchable-select data-search-placeholder="Cari kategori..." class="admin-input form-select w-100">
                    <option value="">-- Pilih Kategori --</option>
                    @foreach($kategoris as $kat)
                        <option value="{{ $kat->id }}">{{ $kat->nama_kategori }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-sm-8 col-lg-4 col-xl-3">
                <label class="form-label small fw-medium mb-1">Catatan</label>
                <input type="text" name="notes" class="admin-input w-100" placeholder="Contoh: Opname akhir bulan">
            </div>
            <div class="col-12 col-sm-4 col-lg-2">
                <button type="submit" class="btn-admin-primary w-100 justify-content-center text-nowrap">
                    <i class="bi bi-plus-lg"></i>
                    <span>Buat Draft</span>
                </button>
            </div>
        </form>
    </x-admin.card>

    <x-admin.table>
        <x-slot:head>
            <tr>
                <th>No. Opname</th>
                <th>Tanggal</th>
                <th>Cakupan</th>
                <th>Petugas</th>
                <th>Status</th>
                <th class="text-end">Aksi</th>
            </tr>
        </x-slot:head>

        <x-slot:body>
            @forelse($opnames as $opname)
                <tr>
                    <td class="font-monospace fw-semibold text-nowrap">{{ $opname->opname_number }}</td>
                    <td class="small text-nowrap">{{ $opname->opname_date->format('d M Y') }}</td>
                    <td class="text-nowrap"><x-admin.badge tone="neutral">{{ strtoupper($opname->scope) }}</x-admin.badge></td>
                    <td class="small text-nowrap">{{ $opname->user?->name }}</td>
                    <td class="text-nowrap">
                        <x-admin.badge :tone="$opname->isFinalized() ? 'success' : 'warning'">
                            {{ strtoupper($opname->status) }}
                        </x-admin.badge>
                    </td>
                    <td class="text-end text-nowrap">
                        <div class="d-inline-flex gap-1">
                            <a href="{{ route('admin.stock-opnames.show', $opname) }}" class="btn-admin-secondary btn-admin-sm">
                                <i class="bi bi-eye"></i>
                                <span>Buka</span>
                            </a>
                            <a href="{{ route('admin.stock-opnames.export', $opname) }}" class="btn-admin-secondary btn-admin-sm">
                                <i class="bi bi-file-earmark-excel"></i>
                                <span>Excel</span>
                            </a>
                        </div>
                    </td>
                </tr>
            @empty
                <x-admin.empty-state colspan="6" icon="bi-clipboard-check" title="Belum ada sesi Stock Opname" description="Mulai sesi baru dari formulir di atas untuk menghitung stok fisik." />
            @endforelse
        </x-slot:body>

        @if($opnames->hasPages())
            <x-slot:footer>
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 small" style="color: var(--admin-muted);">
                    <span>Menampilkan {{ $opnames->firstItem() }}–{{ $opnames->lastItem() }} dari {{ $opnames->total() }} sesi</span>
                    <div>{{ $opnames->links('pagination::bootstrap-4') }}</div>
                </div>
            </x-slot:footer>
        @endif
    </x-admin.table>
@endsection

@push('scripts')
<script>
    (function () {
        const scopeSelect = document.getElementById('opnameScopeSelect');
        const catBox = document.getElementById('partialCategoryBox');
        const catSelect = document.getElementById('opnameCategorySelect');
        function toggleScope() {
            const isPartial = scopeSelect.value === 'partial';
            catBox.style.display = isPartial ? '' : 'none';
            catSelect.required = isPartial;
        }
        scopeSelect.addEventListener('change', toggleScope);
        toggleScope();
    })();
</script>
@endpush
