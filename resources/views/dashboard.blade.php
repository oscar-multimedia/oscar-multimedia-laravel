@extends('layouts.app')

@section('title', 'Dashboard Operasional')

@section('content')
<div class="py-2">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="mb-0">Dashboard Operasional</h3>
        <a href="{{ route('admin.orders.create') }}" class="btn btn-primary">
            <i class="bi bi-plus-lg me-1"></i> Input Pesanan Baru
        </a>
    </div>

    {{-- 4 Kartu KPI Utama --}}
    <div class="row g-3 mb-4">
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Omzet Terbayar (Bulan Ini)</div>
                    <h4 class="fw-bold text-success mt-1 mb-0">Rp {{ number_format($monthlyRevenue, 0, ',', '.') }}</h4>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Pesanan Aktif</div>
                    <h4 class="fw-bold text-primary mt-1 mb-0">{{ $activeOrdersCount }}</h4>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Sisa Tagihan / Piutang</div>
                    <h4 class="fw-bold text-warning mt-1 mb-0">Rp {{ number_format($totalReceivables, 0, ',', '.') }}</h4>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Stok Barang Menipis</div>
                    <h4 class="fw-bold {{ $lowStockProducts->isNotEmpty() ? 'text-danger' : 'text-dark' }} mt-1 mb-0">{{ $lowStockProducts->count() }} Item</h4>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        {{-- Widget Peringatan Stok Menipis --}}
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <span class="fw-bold"><i class="bi bi-exclamation-triangle text-danger me-1"></i> Peringatan Stok Menipis</span>
                    <a href="{{ route('admin.stock-movements.index') }}" class="btn btn-sm btn-outline-primary">Restock</a>
                </div>
                <div class="card-body p-0">
                    <table class="table table-sm table-hover mb-0 align-middle">
                        <thead class="table-light">
                            <tr><th>Produk</th><th>SKU</th><th class="text-end">Stok / Min</th></tr>
                        </thead>
                        <tbody>
                            @forelse($lowStockProducts as $item)
                                <tr>
                                    <td class="ps-3 fw-semibold">{{ $item->nama_produk }}</td>
                                    <td class="small text-muted">{{ $item->sku ?: '-' }}</td>
                                    <td class="pe-3 text-end text-danger fw-bold">{{ $item->stock }} / {{ $item->min_stock }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-center text-muted py-3">Seluruh stok barang fisik aman.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Widget 5 Pesanan Terbaru --}}
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <span class="fw-bold"><i class="bi bi-receipt me-1"></i> 5 Pesanan Terbaru</span>
                    <a href="{{ route('admin.orders.index') }}" class="btn btn-sm btn-outline-dark">Semua Pesanan</a>
                </div>
                <div class="card-body p-0">
                    <table class="table table-sm table-hover mb-0 align-middle">
                        <thead class="table-light">
                            <tr><th>No. Order</th><th>Pelanggan</th><th>Total</th><th>Status</th></tr>
                        </thead>
                        <tbody>
                            @forelse($recentOrders as $order)
                                <tr>
                                    <td class="ps-3"><a href="{{ route('admin.orders.show', $order) }}" class="fw-semibold text-decoration-none">{{ $order->order_number }}</a></td>
                                    <td>{{ $order->customer_name }}</td>
                                    <td>Rp {{ number_format($order->total, 0, ',', '.') }}</td>
                                    <td><span class="badge bg-secondary text-uppercase">{{ $order->status }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-3">Belum ada pesanan.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
