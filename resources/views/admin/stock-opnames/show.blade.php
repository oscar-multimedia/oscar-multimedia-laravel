@extends('layouts.app')

@section('title', 'Detail Stock Opname ' . $opname->opname_number)

@section('content')
    <x-admin.page-header
        :title="$opname->opname_number"
        :subtitle="'Tanggal: ' . $opname->opname_date->format('d M Y') . ' • Cakupan: ' . strtoupper($opname->scope)"
        :backUrl="route('admin.stock-opnames.index')">
        <x-slot:actions>
            @if($opname->isDraft())
                <div class="form-check form-switch mb-0 me-2">
                    <input class="form-check-input" type="checkbox" id="blindCountToggle">
                    <label class="form-check-label small fw-semibold" for="blindCountToggle">Mode Blind Count</label>
                </div>
            @endif
            <a href="{{ route('admin.stock-opnames.export', $opname) }}" class="btn-admin-secondary btn-admin-sm">
                <i class="bi bi-file-earmark-excel"></i>
                <span>Export Excel</span>
            </a>
            <x-admin.badge :tone="$opname->isFinalized() ? 'success' : 'warning'">
                {{ strtoupper($opname->status) }}
            </x-admin.badge>
        </x-slot:actions>
    </x-admin.page-header>

    @if($errors->any())
        <div class="alert alert-danger border-0 shadow-none small mb-3">{{ $errors->first() }}</div>
    @endif

    {{-- Ringkasan Valuasi Selisih --}}
    <x-admin.metric-strip class="admin-metric-strip-3 system-col">
        <x-admin.metric-item
            label="Item Cocok"
            :value="$matchedCount . ' Item'"
            tone="success" />
        <x-admin.metric-item
            label="Item Selisih"
            :value="$varianceCount . ' Item'"
            :tone="$varianceCount > 0 ? 'warning' : 'default'" />
        <x-admin.metric-item
            label="Total Nilai Selisih (HPP)"
            :value="($totalVarianceValue < 0 ? '-' : '') . 'Rp ' . number_format(abs($totalVarianceValue), 0, ',', '.')"
            :tone="$totalVarianceValue < 0 ? 'danger' : 'success'" />
    </x-admin.metric-strip>

    <form action="{{ route('admin.stock-opnames.update', $opname) }}" method="POST">
        @csrf
        @method('PUT')

        <x-admin.table class="mb-3">
            <x-slot:head>
                <tr>
                    <th style="min-width: 170px;">Produk / SKU</th>
                    <th class="system-col text-end text-nowrap">Stok Sistem</th>
                    <th style="min-width: 110px; width: 130px;">Stok Fisik</th>
                    <th class="system-col text-end text-nowrap">Selisih</th>
                    <th class="system-col d-none d-md-table-cell text-end text-nowrap">Nilai Selisih</th>
                    <th style="min-width: 155px; width: 170px;">Alasan</th>
                    <th style="min-width: 180px;">Catatan</th>
                </tr>
            </x-slot:head>

            <x-slot:body>
                @foreach($opname->items as $item)
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $item->produk?->nama_produk }}</div>
                            <div class="small font-monospace" style="color: var(--admin-subtle);">{{ $item->produk?->sku ?: '-' }}</div>
                        </td>
                        <td class="system-col text-end tabular-nums text-nowrap">{{ $item->system_stock }}</td>
                        <td>
                            <input type="number" name="items[{{ $item->id }}][physical_stock]" class="admin-input tabular-nums w-100" min="0" max="1000000" value="{{ $item->physical_stock }}" @disabled(!$opname->isDraft()) required>
                        </td>
                        <td class="system-col text-end fw-bold tabular-nums text-nowrap {{ $item->difference < 0 ? 'text-danger' : ($item->difference > 0 ? 'text-success' : '') }}">
                            {{ $item->difference > 0 ? '+' . $item->difference : $item->difference }}
                        </td>
                        <td class="system-col d-none d-md-table-cell text-end small tabular-nums text-nowrap {{ $item->variance_value < 0 ? 'text-danger' : ($item->variance_value > 0 ? 'text-success' : '') }}">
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
            </x-slot:body>
        </x-admin.table>

        @if($opname->isDraft())
            <div class="d-flex flex-wrap gap-2">
                <button type="submit" class="btn-admin-primary">
                    <i class="bi bi-check2"></i>
                    <span>Simpan Hitung Fisik</span>
                </button>
            </div>
        @endif
    </form>

    @if($opname->isDraft())
        <form action="{{ route('admin.stock-opnames.finalize', $opname) }}" method="POST" class="mt-2"
              data-confirm
              data-confirm-title="Finalisasi Stock Opname"
              data-confirm-message="Finalisasi {{ $opname->opname_number }} akan menyesuaikan stok barang secara permanen. Lanjutkan?"
              data-confirm-label="Ya, Finalisasi"
              data-confirm-icon="bi-check2-circle"
              data-confirm-tone="warning">
            @csrf
            <button type="submit" class="btn-admin-secondary">
                <i class="bi bi-check2-circle"></i>
                <span>Finalize &amp; Sesuaikan Stok</span>
            </button>
        </form>
    @endif
@endsection

@push('scripts')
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
@endpush
