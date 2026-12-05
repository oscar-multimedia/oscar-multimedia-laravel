@extends('layouts.app')

@section('title', 'Kartu Stok & Restock')

@section('content')
<div class="py-2">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <h3 class="mb-0">Kartu Stok &amp; Restock Barang</h3>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.stock-movements.export', request()->query()) }}" class="btn btn-outline-success">
                <i class="bi bi-file-earmark-spreadsheet me-1"></i> Export CSV
            </a>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#restockModal">
                + Restock Barang Masuk
            </button>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <form method="GET" action="{{ route('admin.stock-movements.index') }}" class="card border-0 shadow-sm p-3 mb-3">
        <div class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small mb-1">Produk</label>
                <select name="produk_id" class="form-select">
                    <option value="">Semua Produk</option>
                    @foreach($produks as $p)
                        <option value="{{ $p->id }}" @selected((int) request('produk_id') === $p->id)>{{ $p->nama_produk }} (Stok: {{ $p->stock }})</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-1">Tipe Mutasi</label>
                <select name="type" class="form-select">
                    <option value="">Semua Tipe</option>
                    @foreach(['restock_in', 'order_out', 'order_cancel_in', 'opname_adjustment', 'manual_adjustment'] as $t)
                        <option value="{{ $t }}" @selected(request('type') === $t)>{{ $t }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">Dari Tanggal</label>
                <input type="date" name="date_from" class="form-control" value="{{ request('date_from') }}">
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">Sampai</label>
                <input type="date" name="date_to" class="form-control" value="{{ request('date_to') }}">
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-dark flex-grow-1">Filter</button>
                <a href="{{ route('admin.stock-movements.index') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        </div>
    </form>

    <div class="table-responsive bg-white rounded shadow-sm p-3">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Produk</th>
                    <th>Tipe</th>
                    <th>Perubahan</th>
                    <th>Sebelum → Sesudah</th>
                    <th>Petugas</th>
                    <th>Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($movements as $move)
                    <tr>
                        <td class="small">{{ $move->created_at->format('d M Y H:i') }}</td>
                        <td class="fw-semibold">{{ $move->produk?->nama_produk }}</td>
                        <td><span class="badge bg-light text-dark border">{{ $move->type }}</span></td>
                        <td class="fw-bold {{ $move->quantity < 0 ? 'text-danger' : 'text-success' }}">
                            {{ $move->quantity > 0 ? '+' . $move->quantity : $move->quantity }}
                        </td>
                        <td>{{ $move->stock_before }} → <strong>{{ $move->stock_after }}</strong></td>
                        <td class="small">{{ $move->user?->name ?? '-' }}</td>
                        <td class="small text-muted">{{ $move->notes }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">Belum ada mutasi stok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $movements->links() }}</div>
</div>

{{-- Modal Restock --}}
<div class="modal fade" id="restockModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="{{ route('admin.stock-movements.restock') }}">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Restock Barang Masuk</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-2">
                        <label class="form-label">Barang Fisik *</label>
                        <select name="produk_id" class="form-select" required>
                            @foreach($produks as $p)
                                <option value="{{ $p->id }}">{{ $p->nama_produk }} (Stok saat ini: {{ $p->stock }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Jumlah Masuk *</label>
                        <input type="number" name="quantity" class="form-control" min="1" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">HPP / Harga Modal Satuan Baru (Opsional)</label>
                        <input type="number" name="unit_cost" class="form-control" min="0" placeholder="Kosongkan jika sama dengan HPP saat ini">
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Catatan Supplier</label>
                        <input type="text" name="notes" class="form-control" placeholder="Contoh: Kulakan dari Supplier Jaya">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary">Simpan Restock</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
