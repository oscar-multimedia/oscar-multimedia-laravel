@extends('layouts.app')

@section('title', 'Daftar Pesanan')

@section('content')
    <x-admin.page-header
        title="Daftar Pesanan"
        subtitle="Kelola pesanan toko (walk-in) dan WhatsApp beserta progres pengerjaan serta status pembayarannya.">
        <x-slot:actions>
            <a href="{{ route('admin.orders.export', request()->query()) }}" data-export-base="{{ route('admin.orders.export') }}" class="btn-admin-secondary">
                <i class="bi bi-file-earmark-excel"></i>
                <span>Export Excel</span>
            </a>
            <a href="{{ route('admin.orders.create') }}" class="btn-admin-primary">
                <i class="bi bi-plus-lg"></i>
                <span>Input Pesanan</span>
            </a>
        </x-slot:actions>
    </x-admin.page-header>

    <x-admin.table>
        <x-slot:toolbar>
            <form method="GET" action="{{ route('admin.orders.index') }}" data-auto-filter class="row g-2 align-items-center">
                <div class="col-12 col-xl">
                    <div class="admin-search-wrap">
                        <i class="bi bi-search admin-search-icon"></i>
                        <input type="text" name="search" data-debounce="350" class="admin-input admin-search-input w-100" value="{{ request('search') }}" placeholder="Cari No. Order, nama, atau HP...">
                    </div>
                </div>
                <div class="col-6 col-sm-5 col-xl-3">
                    <select name="status" class="admin-input form-select w-100">
                        <option value="">Semua Status Pengerjaan</option>
                        @foreach(['new' => 'Baru', 'in_progress' => 'Diproses', 'ready' => 'Siap Diambil/Kirim', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan'] as $key => $label)
                            <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-sm-5 col-xl-3">
                    <select name="payment_status" class="admin-input form-select w-100">
                        <option value="">Semua Status Bayar</option>
                        @foreach(['unpaid' => 'Belum Bayar', 'partial' => 'DP / Sebagian', 'paid' => 'Lunas'] as $key => $label)
                            <option value="{{ $key }}" @selected(request('payment_status') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-sm-2 col-xl-auto d-flex justify-content-sm-end">
                    <a href="{{ route('admin.orders.index') }}" class="btn-admin-secondary w-100 w-sm-auto" data-filter-reset>
                        <i class="bi bi-arrow-counterclockwise"></i>
                        <span>Reset</span>
                    </a>
                </div>
            </form>
        </x-slot:toolbar>

        <x-slot:head>
            <tr>
                <th>No. Order</th>
                <th>Pelanggan</th>
                <th class="d-none d-xl-table-cell">Channel</th>
                <th class="text-end">Total</th>
                <th class="text-end">Sisa Tagihan</th>
                <th class="text-center">Pembayaran</th>
                <th class="text-center">Status</th>
                <th class="text-end">Aksi</th>
            </tr>
        </x-slot:head>

        <x-slot:body>
            @forelse($orders as $order)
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
                    $statusTone = match($order->status) {
                        'completed' => 'success',
                        'cancelled' => 'danger',
                        'in_progress' => 'warning',
                        default => 'neutral',
                    };
                    $statusLabel = match($order->status) {
                        'new' => 'Baru',
                        'in_progress' => 'Diproses',
                        'ready' => 'Siap',
                        'completed' => 'Selesai',
                        'cancelled' => 'Batal',
                        default => $order->status,
                    };
                @endphp
                <tr>
                    <td class="text-nowrap">
                        <div class="font-monospace fw-medium">{{ $order->order_number }}</div>
                        <div style="font-size: 0.72rem; color: var(--admin-muted);">{{ $order->created_at->format('d M Y H:i') }}</div>
                    </td>
                    <td>
                        <div class="fw-medium">{{ $order->customer_name }}</div>
                        <div style="font-size: 0.72rem; color: var(--admin-muted);">{{ $order->customer_phone ?: '-' }}</div>
                        <div class="d-xl-none" style="font-size: 0.71rem; color: var(--admin-subtle);">
                            {{ $order->channelLabel() }} &middot; {{ $order->isPickup() ? 'Di Toko' : 'Diantar' }}
                        </div>
                    </td>
                    <td class="d-none d-xl-table-cell text-nowrap" style="color: var(--admin-muted);">
                        {{ $order->channelLabel() }} &middot; {{ $order->isPickup() ? 'Pick Up' : 'Diantar' }}
                    </td>
                    <td class="text-end tabular-nums fw-medium text-nowrap">Rp {{ number_format($order->total, 0, ',', '.') }}</td>
                    <td class="text-end tabular-nums fw-medium text-nowrap" style="color: {{ $order->remaining_amount > 0 ? 'var(--admin-gold-text)' : 'var(--admin-success-text)' }};">
                        Rp {{ number_format($order->remaining_amount, 0, ',', '.') }}
                    </td>
                    <td class="text-center text-nowrap">
                        <x-admin.badge :tone="$payTone">{{ $payLabel }}</x-admin.badge>
                        @if($order->paymentProofs->where('status', 'pending')->isNotEmpty())
                            <div class="mt-1">
                                <x-admin.badge tone="warning">Verifikasi Bukti</x-admin.badge>
                            </div>
                        @endif
                    </td>
                    <td class="text-center text-nowrap">
                        <x-admin.badge :tone="$statusTone">{{ $statusLabel }}</x-admin.badge>
                    </td>
                    <td class="text-end text-nowrap">
                        <div class="d-inline-flex gap-1">
                            <a href="{{ route('admin.orders.show', $order) }}" class="btn-admin-secondary btn-admin-sm">
                                <i class="bi bi-eye"></i>
                                <span>Detail</span>
                            </a>
                            <a href="{{ route('admin.orders.receipt', $order) }}" target="_blank" class="btn-admin-secondary btn-admin-sm" title="Cetak Nota">
                                <i class="bi bi-printer"></i>
                                <span>Nota</span>
                            </a>
                        </div>
                    </td>
                </tr>
            @empty
                <x-admin.empty-state
                    icon="bi-receipt"
                    title="Belum ada pesanan"
                    description="Buat pesanan walk-in atau WhatsApp baru untuk mulai mencatat transaksi."
                    colspan="8" />
            @endforelse
        </x-slot:body>

        @if($orders->hasPages())
            <x-slot:footer>
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 small" style="color: var(--admin-muted);">
                    <span>Menampilkan {{ $orders->firstItem() }}–{{ $orders->lastItem() }} dari {{ $orders->total() }} pesanan</span>
                    <div>{{ $orders->links('pagination::bootstrap-4') }}</div>
                </div>
            </x-slot:footer>
        @endif
    </x-admin.table>
@endsection
