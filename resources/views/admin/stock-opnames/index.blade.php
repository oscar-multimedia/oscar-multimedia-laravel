@extends('layouts.app')

@section('title', 'Stock Opname')

@section('content')
<div class="py-2">
    <h3 class="mb-4">Stock Opname Barang Fisik</h3>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <div class="card border-0 shadow-sm p-3 mb-4">
        <h5 class="fw-bold mb-3">Mulai Sesi Stock Opname Baru</h5>
        <form action="{{ route('admin.stock-opnames.store') }}" method="POST" class="row g-2 align-items-end">
            @csrf
            <div class="col-md-2">
                <label class="form-label small">Tanggal</label>
                <input type="date" name="opname_date" class="form-control" value="{{ date('Y-m-d') }}" required>
            </div>
            <div class="col-md-2">
                <label class="form-label small">Cakupan</label>
                <select name="scope" id="opnameScopeSelect" class="form-select">
                    <option value="full">Full (Semua Barang)</option>
                    <option value="partial">Parsial (Per Kategori)</option>
                </select>
            </div>
            <div class="col-md-3" id="partialCategoryBox" style="display: none;">
                <label class="form-label small">Filter Kategori</label>
                <select name="kategori_id" class="form-select">
                    <option value="">-- Pilih Kategori --</option>
                    @foreach($kategoris as $kat)
                        <option value="{{ $kat->id }}">{{ $kat->nama_kategori }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small">Catatan</label>
                <input type="text" name="notes" class="form-control" placeholder="Contoh: Opname akhir bulan">
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100">+ Buat Draft</button>
            </div>
        </form>
    </div>

    <div class="table-responsive bg-white rounded shadow-sm p-3">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>No. Opname</th>
                    <th>Tanggal</th>
                    <th>Cakupan</th>
                    <th>Petugas</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($opnames as $opname)
                    <tr>
                        <td class="fw-semibold">{{ $opname->opname_number }}</td>
                        <td>{{ $opname->opname_date->format('d M Y') }}</td>
                        <td><span class="badge bg-light text-dark border text-uppercase">{{ $opname->scope }}</span></td>
                        <td>{{ $opname->user?->name }}</td>
                        <td><span class="badge {{ $opname->isFinalized() ? 'bg-success' : 'bg-warning text-dark' }} text-uppercase">{{ $opname->status }}</span></td>
                        <td>
                            <a href="{{ route('admin.stock-opnames.show', $opname) }}" class="btn btn-sm btn-primary">Buka</a>
                            <a href="{{ route('admin.stock-opnames.export', $opname) }}" class="btn btn-sm btn-outline-success">CSV</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">Belum ada sesi Stock Opname.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $opnames->links() }}</div>
</div>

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
