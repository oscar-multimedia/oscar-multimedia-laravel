@extends('layouts.app')

@section('title', 'Stock Opname')

@section('content')
    <x-admin.page-header title="Stock Opname Barang Fisik" subtitle="Rekonsiliasi stok fisik gudang dengan saldo stok sistem" />

    @if(session('success'))
        <div class="alert alert-success border-0 shadow-none small mb-3">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger border-0 shadow-none small mb-3">{{ $errors->first() }}</div>
    @endif

    <x-admin.card title="Mulai Sesi Stock Opname Baru" class="mb-4">
        <form action="{{ route('admin.stock-opnames.store') }}" method="POST" class="row g-2 align-items-end">
            @csrf
            <div class="col-md-2">
                <label class="form-label small fw-medium mb-1">Tanggal</label>
                <input type="date" name="opname_date" class="admin-input w-100" value="{{ date('Y-m-d') }}" required>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-medium mb-1">Cakupan</label>
                <select name="scope" id="opnameScopeSelect" class="admin-input form-select w-100">
                    <option value="full">Full (Semua Barang)</option>
                    <option value="partial">Parsial (Per Kategori)</option>
                </select>
            </div>
            <div class="col-md-3" id="partialCategoryBox" style="display: none;">
                <label class="form-label small fw-medium mb-1">Filter Kategori</label>
                <select name="kategori_id" class="admin-input form-select w-100">
                    <option value="">-- Pilih Kategori --</option>
                    @foreach($kategoris as $kat)
                        <option value="{{ $kat->id }}">{{ $kat->nama_kategori }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-medium mb-1">Catatan</label>
                <input type="text" name="notes" class="admin-input w-100" placeholder="Contoh: Opname akhir bulan">
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn-admin-primary w-100 justify-content-center">
                    <i class="bi bi-plus-lg"></i>
                    <span>Buat Draft</span>
                </button>
            </div>
        </form>
    </x-admin.card>

    <x-admin.table>
        <thead>
            <tr>
                <th>No. Opname</th>
                <th>Tanggal</th>
                <th>Cakupan</th>
                <th>Petugas</th>
                <th>Status</th>
                <th class="text-end">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($opnames as $opname)
                <tr>
                    <td class="fw-semibold tabular-nums">{{ $opname->opname_number }}</td>
                    <td class="small">{{ $opname->opname_date->format('d M Y') }}</td>
                    <td><x-admin.badge variant="neutral">{{ strtoupper($opname->scope) }}</x-admin.badge></td>
                    <td class="small">{{ $opname->user?->name }}</td>
                    <td>
                        <x-admin.badge :variant="$opname->isFinalized() ? 'success' : 'warning'">
                            {{ strtoupper($opname->status) }}
                        </x-admin.badge>
                    </td>
                    <td class="text-end">
                        <div class="d-inline-flex gap-1">
                            <a href="{{ route('admin.stock-opnames.show', $opname) }}" class="btn-admin-primary btn-admin-sm">Buka</a>
                            <a href="{{ route('admin.stock-opnames.export', $opname) }}" class="btn-admin-secondary btn-admin-sm">CSV</a>
                        </div>
                    </td>
                </tr>
            @empty
                <x-admin.empty-state colspan="6" icon="bi-clipboard-check" title="Belum ada sesi Stock Opname" subtitle="Mulai sesi baru dari formulir di atas untuk menghitung stok fisik." />
            @endforelse
        </tbody>
    </x-admin.table>

    <div class="mt-3">{{ $opnames->links() }}</div>

    <script>
        (function () {
            const scopeSelect = document.getElementById('opnameScopeSelect');
            const catBox = document.getElementById('partialCategoryBox');
            function toggleScope() {
                catBox.style.display = scopeSelect.value === 'partial' ? '' : 'none';
            }
            scopeSelect.addEventListener('change', toggleScope);
            toggleScope();
        })();
    </script>
@endsection
