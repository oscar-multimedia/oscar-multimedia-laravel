@extends('layouts.app')

@section('title', 'Detail Stock Opname ' . $opname->opname_number)

@section('content')
    <x-admin.page-header
        :title="$opname->opname_number"
        :subtitle="'Tanggal: ' . $opname->opname_date->format('d M Y') . ' • Cakupan: ' . strtoupper($opname->scope)"
        :backUrl="route('admin.stock-opnames.index')">
        @if($opname->isDraft())
            <div class="form-check form-switch mb-0 me-2">
                <input class="form-check-input" type="checkbox" id="blindCountToggle">
                <label class="form-check-label small fw-semibold" for="blindCountToggle">Mode Blind Count</label>
            </div>
        @endif
        <a href="{{ route('admin.stock-opnames.export', $opname) }}" class="btn-admin-secondary btn-admin-sm">
            <i class="bi bi-download"></i>
            <span>Export CSV</span>
        </a>
        <x-admin.badge :variant="$opname->isFinalized() ? 'success' : 'warning'">
            {{ strtoupper($opname->status) }}
        </x-admin.badge>
    </x-admin.page-header>

    @if(session('success'))
        <div class="alert alert-success border-0 shadow-none small mb-3">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger border-0 shadow-none small mb-3">{{ $errors->first() }}</div>
    @endif

    {{-- Ringkasan Valuasi Selisih --}}
    <div class="admin-metric-strip mb-4 system-col">
        <div class="admin-metric-cell">
            <div class="admin-metric-label">Item Cocok</div>
            <div class="admin-metric-value text-success tabular-nums">{{ $matchedCount }} Item</div>
        </div>
        <div class="admin-metric-cell">
            <div class="admin-metric-label">Item Selisih</div>
            <div class="admin-metric-value text-warning tabular-nums">{{ $varianceCount }} Item</div>
        </div>
        <div class="admin-metric-cell">
            <div class="admin-metric-label">Total Nilai Selisih (HPP)</div>
            <div class="admin-metric-value tabular-nums {{ $totalVarianceValue < 0 ? 'text-danger' : 'text-success' }}">
                {{ $totalVarianceValue < 0 ? '-' : '' }}Rp {{ number_format(abs($totalVarianceValue), 0, ',', '.') }}
            </div>
        </div>
    </div>

    <form action="{{ route('admin.stock-opnames.update', $opname) }}" method="POST">
        @csrf
        @method('PUT')

        <x-admin.table class="mb-3">
            <thead>
                <tr>
                    <th>Produk / SKU</th>
                    <th class="system-col text-end">Stok Sistem</th>
                    <th style="width: 130px;">Stok Fisik</th>
                    <th class="system-col text-end">Selisih</th>
                    <th class="system-col text-end">Nilai Selisih</th>
                    <th style="width: 170px;">Alasan</th>
                    <th>Catatan</th>
                </tr>
            </thead>
            <tbody>
                @foreach($opname->items as $item)
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $item->produk?->nama_produk }}</div>
                            <div class="small font-monospace" style="color: var(--admin-subtle);">{{ $item->produk?->sku ?: '-' }}</div>
                        </td>
                        <td class="system-col text-end tabular-nums">{{ $item->system_stock }}</td>
                        <td>
                            <input type="number" name="items[{{ $item->id }}][physical_stock]" class="admin-input tabular-nums w-100" min="0" value="{{ $item->physical_stock }}" @disabled(!$opname->isDraft()) required>
                        </td>
                        <td class="system-col text-end fw-bold tabular-nums {{ $item->difference < 0 ? 'text-danger' : ($item->difference > 0 ? 'text-success' : '') }}">
                            {{ $item->difference > 0 ? '+' . $item->difference : $item->difference }}
                        </td>
                        <td class="system-col text-end small tabular-nums {{ $item->variance_value < 0 ? 'text-danger' : ($item->variance_value > 0 ? 'text-success' : '') }}">
                            {{ $item->variance_value < 0 ? '-' : '' }}Rp {{ number_format(abs($item->variance_value), 0, ',', '.') }}
                        </td>
                        <td>
                            <select name="items[{{ $item->id }}][reason]" class="admin-input form-select w-100" @disabled(!$opname->isDraft())>
                                <option value="">-</option>
                                @foreach(['damaged' => 'Rusak', 'lost' => 'Hilang', 'miscounted' => 'Salah Hitung', 'bonus_supplier' => 'Bonus Supplier', 'other' => 'Lainnya'] as $rk => $rl)
                                    <option value="{{ $rk }}" @selected($item->reason === $rk)>{{ $rl }}</option>
                                @endforeach
                            </select>
                        </td>
                        <td>
                            <input type="text" name="items[{{ $item->id }}][notes]" class="admin-input w-100" value="{{ $item->notes }}" @disabled(!$opname->isDraft())>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </x-admin.table>

        @if($opname->isDraft())
            <div class="d-flex flex-wrap gap-2">
                <button type="submit" class="btn-admin-primary">Simpan Hitung Fisik</button>
            </div>
        @endif
    </form>

    @if($opname->isDraft())
        <form action="{{ route('admin.stock-opnames.finalize', $opname) }}" method="POST" class="mt-2" onsubmit="return confirm('Finalisasi akan menyesuaikan stok barang secara permanen. Lanjutkan?')">
            @csrf
            <button type="submit" class="btn-admin-secondary">
                <i class="bi bi-check2-circle"></i>
                <span>Finalize &amp; Sesuaikan Stok</span>
            </button>
        </form>
    @endif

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
