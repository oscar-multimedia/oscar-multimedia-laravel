@extends('layouts.guest')

@section('title', 'Pesanan Saya - Oscar Multimedia')

@section('content')
<div class="container py-4">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1" style="color: #1e1b16;">
                <i class="bi bi-bag-check me-2" style="color: #d9a426;"></i>Pesanan Saya
            </h1>
            <p class="text-muted small mb-0">Pantau progres pengerjaan dan status verifikasi pembayaran Anda.</p>
        </div>
        <a href="{{ route('produk') }}" class="btn btn-sm fw-bold rounded-pill px-3" style="background-color: #e8b535; color: #1e1b16;">
            <i class="bi bi-plus-lg me-1"></i>Pesan Produk Lain
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show rounded-3 mb-3" role="alert" data-auto-dismiss="3500">
            <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    @endif

    @if($orders->isEmpty())
        <div class="card border rounded-4 shadow-sm text-center py-5 px-3">
            <div class="card-body">
                <i class="bi bi-receipt display-4 text-muted d-block mb-3"></i>
                <h2 class="h5 fw-bold mb-2">Belum Ada Pesanan</h2>
                <p class="text-muted small mb-4">Anda belum pernah melakukan pemesanan online di Oscar Multimedia.</p>
                <a href="{{ route('produk') }}" class="btn fw-bold px-4 rounded-pill" style="background-color: #e8b535; color: #1e1b16;">
                    Mulai Belanja Sekarang
                </a>
            </div>
        </div>
    @else
        <div class="d-flex flex-column gap-3">
            @foreach($orders as $order)
                @php
                    $statusLabel = match($order->status) {
                        'new' => 'Menunggu / Baru',
                        'in_progress' => 'Sedang Diproses',
                        'ready' => $order->isPickup() ? 'Siap Diambil' : 'Siap Diantar',
                        'completed' => 'Selesai',
                        'cancelled' => 'Dibatalkan',
                        default => $order->status,
                    };
                    $statusClass = match($order->status) {
                        'completed' => 'bg-success-subtle text-success border-success-subtle',
                        'cancelled' => 'bg-danger-subtle text-danger border-danger-subtle',
                        'in_progress', 'ready' => 'bg-warning-subtle text-dark border-warning',
                        default => 'bg-light text-dark border',
                    };
                    $payLabel = match($order->payment_status) {
                        'paid' => 'Lunas',
                        'partial' => 'DP Terverifikasi',
                        default => 'Belum Bayar',
                    };
                    $latestProof = $order->paymentProofs->first();
                @endphp
                <div class="card border rounded-4 shadow-sm">
                    <div class="card-body p-3 p-md-4">
                        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 border-bottom pb-3 mb-3">
                            <div>
                                <div class="font-monospace fw-bold">{{ $order->order_number }}</div>
                                <div class="small text-muted">{{ $order->created_at->format('d M Y, H:i') }} WIB</div>
                            </div>
                            <div class="d-flex flex-wrap gap-2">
                                <span class="badge border rounded-pill px-3 py-2 {{ $statusClass }}">{{ $statusLabel }}</span>
                                <span class="badge border rounded-pill px-3 py-2 {{ $order->payment_status === 'paid' ? 'bg-success-subtle text-success border-success-subtle' : 'bg-light text-dark' }}">
                                    {{ $payLabel }}
                                </span>
                                @if($latestProof && $latestProof->isPending())
                                    <span class="badge bg-info-subtle text-dark border border-info-subtle rounded-pill px-3 py-2">
                                        Bukti Menunggu Verifikasi
                                    </span>
                                @elseif($latestProof && $latestProof->isRejected() && $order->remaining_amount > 0 && $order->status !== 'cancelled')
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-3 py-2">
                                        Bukti Ditolak — Upload Ulang
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="row g-2 align-items-center">
                            <div class="col-12 col-md-7">
                                <div class="small text-muted mb-1">{{ $order->items->count() }} item pesanan:</div>
                                <ul class="list-unstyled small mb-0">
                                    @foreach($order->items->take(3) as $item)
                                        <li>&bull; {{ $item->product_name }} ({{ $item->quantity }}x)</li>
                                    @endforeach
                                    @if($order->items->count() > 3)
                                        <li class="text-muted">+ {{ $order->items->count() - 3 }} item lainnya</li>
                                    @endif
                                </ul>
                            </div>

                            <div class="col-12 col-md-5 text-md-end">
                                <div class="small text-muted">Total Tagihan</div>
                                <div class="fs-5 fw-bold text-danger mb-2">Rp {{ number_format($order->total, 0, ',', '.') }}</div>
                                <a href="{{ route('customer.orders.show', $order) }}" class="btn btn-sm fw-semibold rounded-pill px-3" style="background-color: #e8b535; color: #1e1b16;">
                                    <i class="bi bi-eye me-1"></i>Lihat Detail &amp; Bayar
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        @if($orders->hasPages())
            <div class="mt-4 d-flex justify-content-center">
                {{ $orders->links('pagination::bootstrap-4') }}
            </div>
        @endif
    @endif
</div>
@endsection
