@extends('layouts.app')

@section('title', 'Detail Stock Opname ' . $opname->opname_number)

@section('content')
<div class="py-2">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h3 class="mb-0">{{ $opname->opname_number }}</h3>
            <small class="text-muted">Tanggal: {{ $opname->opname_date->format('d M Y') }} &bull; Cakupan: {{ strtoupper($opname->scope) }}</small>
        </div>
        <div class="d-flex gap-2 align-items-center">
            @if($opname->isDraft())
                <div class="form-check form-switch me-2">
                    <input class="form-check-input" type="checkbox" id="blindCountToggle">
                    <label class="form-check-label small fw-semibold" for="blindCountToggle">Mode Blind Count</label>
                </div>
            @endif
            <a href="{{ route('admin.stock-opnames.export', $opname) }}" class="btn btn-outline-success btn-sm">Export CSV</a>
            <span class="badge {{ $opname->isFinalized() ? 'bg-success' : 'bg-warning text-dark' }} fs-6 text-uppercase">{{ $opname->status }}</span>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    {{-- Ringkasan Valuasi Selisih --}}
    <div class="row g-3 mb-3 system-col">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm p-3">
                <div class="small text-muted">Item Cocok</div>
                <div class="fs-5 fw-bold text-success">{{ $matchedCount }} Item</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm p-3">
                <div class="small text-muted">Item Selisih</div>
                <div class="fs-5 fw-bold text-warning">{{ $varianceCount }} Item</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm p-3">
                <div class="small text-muted">Total Nilai Selisih (HPP)</div>
                <div class="fs-5 fw-bold {{ $totalVarianceValue < 0 ? 'text-danger' : 'text-success' }}">
                    {{ $totalVarianceValue < 0 ? '-' : '' }}Rp {{ number_format(abs($totalVarianceValue), 0, ',', '.') }}
                </div>
            </div>
        </div>
    </div>

    <form action="{{ route('admin.stock-opnames.update', $opname) }}" method="POST">
        @csrf
        @method('PUT')
        <div class="table-responsive bg-white rounded shadow-sm p-3 mb-3">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Produk / SKU</th>
                        <th class="system-col">Stok Sistem</th>
                        <th style="width: 130px;">Stok Fisik</th>
                        <th class="system-col">Selisih</th>
                        <th class="system-col">Nilai Selisih</th>
                        <th style="width: 160px;">Alasan</th>
                        <th>Catatan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($opname->items as $item)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $item->produk?->nama_produk }}</div>
                                <div class="small text-muted">{{ $item->produk?->sku ?: '-' }}</div>
                            </td>
                            <td class="system-col">{{ $item->system_stock }}</td>
                            <td>
                                <input type="number" name="items[{{ $item->id }}][physical_stock]" class="form-control form-control-sm" min="0" value="{{ $item->physical_stock }}" @disabled(!$opname->isDraft()) required>
                            </td>
                            <td class="system-col fw-bold {{ $item->difference < 0 ? 'text-danger' : ($item->difference > 0 ? 'text-success' : '') }}">
                                {{ $item->difference > 0 ? '+' . $item->difference : $item->difference }}
                            </td>
                            <td class="system-col small {{ $item->variance_value < 0 ? 'text-danger' : ($item->variance_value > 0 ? 'text-success' : 'text-muted') }}">
                                {{ $item->variance_value < 0 ? '-' : '' }}Rp {{ number_format(abs($item->variance_value), 0, ',', '.') }}
                            </td>
                            <td>
                                <select name="items[{{ $item->id }}][reason]" class="form-select form-select-sm" @disabled(!$opname->isDraft())>
                                    <option value="">-</option>
                                    @foreach(['damaged' => 'Rusak', 'lost' => 'Hilang', 'miscounted' => 'Salah Hitung', 'bonus_supplier' => 'Bonus Supplier', 'other' => 'Lainnya'] as $rk => $rl)
                                        <option value="{{ $rk }}" @selected($item->reason === $rk)>{{ $rl }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td>
                                <input type="text" name="items[{{ $item->id }}][notes]" class="form-control form-control-sm" value="{{ $item->notes }}" @disabled(!$opname->isDraft())>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if($opname->isDraft())
            <button type="submit" class="btn btn-primary">Simpan Hitung Fisik</button>
        @endif
    </form>

    @if($opname->isDraft())
        <form action="{{ route('admin.stock-opnames.finalize', $opname) }}" method="POST" class="mt-3" onsubmit="return confirm('Finalisasi akan menyesuaikan stok barang secara permanen. Lanjutkan?')">
            @csrf
            <button type="submit" class="btn btn-success">Finalize &amp; Sesuaikan Stok</button>
        </form>
    @endif
</div>

<script>
    (function () {
        const toggle = document.getElementById('blindCountToggle');
        if (!toggle) return;
        toggle.addEventListener('change', function () {
            document.querySelectorAll('.system-col').forEach(el => {
                el.style.display = this.checked ? 'none' : '';
            });
        });
    })();
</script>
@endsection
