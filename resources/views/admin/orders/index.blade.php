@extends('layouts.app')

@section('title', 'Pesanan Manual')

@section('content')
<div class="py-2">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <h3 class="mb-0">Daftar Pesanan (Walk-in &amp; WhatsApp)</h3>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.orders.export', request()->query()) }}" class="btn btn-outline-success">
                <i class="bi bi-file-earmark-spreadsheet me-1"></i> Export CSV
            </a>
            <a href="{{ route('admin.orders.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-lg me-1"></i> Input Pesanan Baru
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <form method="GET" action="{{ route('admin.orders.index') }}" class="card border-0 shadow-sm p-3 mb-3">
        <div class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small mb-1">Cari No. Order / Pelanggan / HP</label>
                <input type="text" name="search" class="form-control" value="{{ request('search') }}" placeholder="Contoh: ORD- atau Budi">
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-1">Status Pengerjaan</label>
                <select name="status" class="form-select">
                    <option value="">Semua Status</option>
                    @foreach(['new' => 'Baru', 'in_progress' => 'Diproses', 'ready' => 'Siap Diambil/Kirim', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan'] as $key => $label)
                        <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-1">Status Pembayaran</label>
                <select name="payment_status" class="form-select">
                    <option value="">Semua Pembayaran</option>
                    @foreach(['unpaid' => 'Belum Bayar', 'partial' => 'DP / Sebagian', 'paid' => 'Lunas'] as $key => $label)
                        <option value="{{ $key }}" @selected(request('payment_status') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-dark flex-grow-1">Filter</button>
                <a href="{{ route('admin.orders.index') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        </div>
    </form>

    <div class="table-responsive bg-white rounded shadow-sm p-3">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>No. Order</th>
                    <th>Pelanggan</th>
                    <th>Channel / Metode</th>
                    <th>Total</th>
                    <th>Terbayar / Sisa</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($orders as $order)
                    @php
                        $payBadge = match($order->payment_status) {
                            'paid' => 'bg-success',
                            'partial' => 'bg-warning text-dark',
                            default => 'bg-danger',
                        };
                    @endphp
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $order->order_number }}</div>
                            <div class="small text-muted">{{ $order->created_at->format('d M Y H:i') }}</div>
                        </td>
                        <td>
                            <div class="fw-semibold">{{ $order->customer_name }}</div>
                            <div class="small text-muted">{{ $order->customer_phone ?: '-' }}</div>
                        </td>
                        <td>
                            <span class="badge bg-light text-dark border">{{ $order->channel === 'whatsapp' ? 'WhatsApp' : 'Walk-in' }}</span>
                            <span class="badge bg-light text-dark border">{{ $order->isPickup() ? 'Pick Up' : 'Diantar' }}</span>
                        </td>
                        <td class="fw-semibold">Rp {{ number_format($order->total, 0, ',', '.') }}</td>
                        <td>
                            <span class="badge {{ $payBadge }}">{{ strtoupper($order->payment_status) }}</span>
                            <div class="small text-muted mt-1">
                                Bayar: Rp {{ number_format($order->paid_amount, 0, ',', '.') }}
                                @if($order->remaining_amount > 0)
                                    <br><span class="text-danger">Sisa: Rp {{ number_format($order->remaining_amount, 0, ',', '.') }}</span>
                                @endif
                            </div>
                        </td>
                        <td><span class="badge bg-dark text-uppercase">{{ str_replace('_', ' ', $order->status) }}</span></td>
                        <td>
                            <a href="{{ route('admin.orders.show', $order) }}" class="btn btn-sm btn-primary">Detail</a>
                            <a href="{{ route('admin.orders.receipt', $order) }}" target="_blank" class="btn btn-sm btn-outline-secondary" title="Cetak Nota"><i class="bi bi-printer"></i></a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">Belum ada pesanan yang tercatat.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $orders->links() }}</div>
</div>
@endsection
