@extends('layouts.app')

@section('title', 'Dashboard Operasional')

@section('content')
    <x-admin.page-header
        title="Ringkasan Operasional"
        subtitle="Data real-time transaksi kasir, piutang DP, dan peringatan stok gudang">
        <x-slot:actions>
            <a href="{{ route('admin.orders.export') }}" class="btn-admin-secondary">
                <i class="bi bi-file-earmark-excel"></i>
                <span>Export Excel</span>
            </a>
            <a href="{{ route('admin.orders.create') }}" class="btn-admin-primary">
                <i class="bi bi-plus-lg"></i>
                <span>Input Pesanan</span>
            </a>
        </x-slot:actions>
    </x-admin.page-header>

    {{-- Unified Horizontal Metric Strip --}}
    <x-admin.metric-strip>
        <x-admin.metric-item
            label="Omzet Terbayar (Bulan Ini)"
            :value="'Rp ' . number_format($monthlyRevenue, 0, ',', '.')"
            hint="Dari pembayaran masuk bulan berjalan"
            tone="success" />
        <x-admin.metric-item
            label="Pesanan Aktif"
            :value="$activeOrdersCount"
            hint="Status baru, diproses, atau siap" />
        <x-admin.metric-item
            label="Sisa Tagihan (DP / Belum Bayar)"
            :value="'Rp ' . number_format($totalReceivables, 0, ',', '.')"
            hint="Menunggu pelunasan pelanggan"
            tone="warning" />
        <x-admin.metric-item
            label="Stok di Bawah Minimum"
            :value="$lowStockProducts->count() . ' item'"
            :hint="$lowStockProducts->isNotEmpty() ? 'Perlu restock segera' : 'Seluruh stok aman'"
            :tone="$lowStockProducts->isNotEmpty() ? 'danger' : 'default'" />
    </x-admin.metric-strip>

    {{-- Asymmetric 8-col / 4-col Operational Grid --}}
    <div class="row g-4 align-items-start">
        <div class="col-lg-8">
            <x-admin.card title="Pesanan Terbaru" :noPadding="true">
                <x-slot:headerActions>
                    <a href="{{ route('admin.orders.index') }}" class="text-decoration-none small fw-medium" style="color: var(--admin-muted);">
                        Lihat semua →
                    </a>
                </x-slot:headerActions>

                <div class="table-responsive">
                    <table class="table admin-table align-middle">
                        <thead>
                            <tr>
                                <th>No. Order</th>
                                <th>Pelanggan</th>
                                <th>Metode</th>
                                <th class="text-end">Total</th>
                                <th class="text-end">Pembayaran</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentOrders as $order)
                                @php
                                    $payTone = match($order->payment_status) {
                                        'paid' => 'success',
                                        'partial' => 'warning',
                                        default => 'danger',
                                    };
                                    $payLabel = match($order->payment_status) {
                                        'paid' => 'Lunas',
                                        'partial' => 'DP',
                                        default => 'Belum Bayar',
                                    };
                                @endphp
                                <tr>
                                    <td class="font-monospace fw-medium">
                                        <a href="{{ route('admin.orders.show', $order) }}" class="text-decoration-none" style="color: var(--admin-text);">
                                            {{ $order->order_number }}
                                        </a>
                                    </td>
                                    <td>{{ $order->customer_name }}</td>
                                    <td style="color: var(--admin-muted);">
                                        {{ $order->channel === 'whatsapp' ? 'WhatsApp' : 'Walk-in' }} &middot; {{ $order->isPickup() ? 'Pick Up' : 'Diantar' }}
                                    </td>
                                    <td class="text-end tabular-nums fw-medium">Rp {{ number_format($order->total, 0, ',', '.') }}</td>
                                    <td class="text-end">
                                        <x-admin.badge :tone="$payTone">{{ $payLabel }}</x-admin.badge>
                                    </td>
                                </tr>
                            @empty
                                <x-admin.empty-state
                                    icon="bi-receipt"
                                    title="Belum ada pesanan"
                                    description="Pesanan walk-in atau WhatsApp yang diinput akan muncul di sini."
                                    colspan="5" />
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-admin.card>
        </div>

        <div class="col-lg-4">
            <x-admin.card title="Peringatan Stok Menipis" :noPadding="true">
                <x-slot:headerActions>
                    <a href="{{ route('admin.stock-movements.index') }}" class="text-decoration-none small fw-semibold" style="color: var(--admin-gold-text);">
                        Restock
                    </a>
                </x-slot:headerActions>

                @if($lowStockProducts->isEmpty())
                    <x-admin.empty-state
                        icon="bi-check2-circle"
                        title="Stok aman"
                        description="Seluruh barang fisik berada di atas batas minimum." />
                @else
                    <div class="list-group list-group-flush">
                        @foreach($lowStockProducts as $item)
                            <div class="list-group-item px-3 py-3 d-flex justify-content-between align-items-center gap-2" style="border-color: var(--admin-divider);">
                                <div class="min-w-0">
                                    <div class="fw-medium text-truncate" style="font-size: 0.82rem; color: var(--admin-text);">{{ $item->nama_produk }}</div>
                                    <div class="font-monospace" style="font-size: 0.74rem; color: var(--admin-muted);">{{ $item->sku ?: '-' }}</div>
                                </div>
                                <div class="text-end flex-shrink-0 tabular-nums">
                                    <div class="fw-semibold" style="font-size: 0.82rem; color: var(--admin-danger-text);">{{ $item->stock }} tersisa</div>
                                    <div style="font-size: 0.72rem; color: var(--admin-muted);">Min. {{ $item->min_stock }}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-admin.card>
        </div>
    </div>
@endsection
