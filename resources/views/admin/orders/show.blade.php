@extends('layouts.app')

@section('title', 'Detail Pesanan ' . $order->order_number)

@section('content')
<div class="py-2">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h3 class="mb-0">{{ $order->order_number }}</h3>
            <small class="text-muted">Dibuat {{ $order->created_at->format('d M Y H:i') }} oleh {{ $order->creator?->name ?? 'Admin' }}</small>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @if($waSummary = $order->whatsappSummaryUrl())
                <a href="{{ $waSummary }}" target="_blank" rel="noopener" class="btn btn-success btn-sm">
                    <i class="bi bi-whatsapp me-1"></i> Kirim Nota via WA
                </a>
            @endif
            @if($order->status === 'ready' && ($waReady = $order->whatsappReadyUrl()))
                <a href="{{ $waReady }}" target="_blank" rel="noopener" class="btn btn-outline-success btn-sm">
                    <i class="bi bi-whatsapp me-1"></i> Kabari Siap via WA
                </a>
            @endif
            <a href="{{ route('admin.orders.receipt', $order) }}" target="_blank" class="btn btn-outline-dark btn-sm">
                <i class="bi bi-printer me-1"></i> Cetak Nota
            </a>
            <a href="{{ route('admin.orders.index') }}" class="btn btn-outline-secondary btn-sm">Kembali</a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm p-3 mb-3">
                <h5 class="fw-bold mb-3">Rincian Item</h5>
                <div class="table-responsive">
                    <table class="table table-sm align-middle">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th>Harga</th>
                                <th>Qty</th>
                                <th class="text-end">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($order->items as $item)
                                <tr>
                                    <td>
                                        <div class="fw-semibold">{{ $item->product_name }} <span class="badge bg-light text-dark border">{{ $item->item_type === 'service' ? 'Jasa' : 'Barang' }}</span></div>
                                        @if($item->notes)
                                            <div class="small text-muted">{{ $item->notes }}</div>
                                        @endif
                                    </td>
                                    <td>Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                                    <td>{{ $item->quantity }}</td>
                                    <td class="text-end fw-semibold">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="border-top pt-2">
                    <div class="d-flex justify-content-between"><span>Subtotal</span><span>Rp {{ number_format($order->subtotal, 0, ',', '.') }}</span></div>
                    @if($order->discount > 0)
                        <div class="d-flex justify-content-between text-success"><span>Diskon</span><span>- Rp {{ number_format($order->discount, 0, ',', '.') }}</span></div>
                    @endif
                    <div class="d-flex justify-content-between"><span>Ongkos Kirim</span><span>Rp {{ number_format($order->shipping_cost, 0, ',', '.') }}</span></div>
                    <div class="d-flex justify-content-between fs-5 fw-bold mt-2 pt-2 border-top">
                        <span>Total</span><span>Rp {{ number_format($order->total, 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm p-3">
                <h5 class="fw-bold mb-3">Riwayat Pembayaran (DP &amp; Pelunasan)</h5>
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr><th>Waktu</th><th>Jenis</th><th>Metode</th><th>Penerima</th><th class="text-end">Nominal</th></tr>
                    </thead>
                    <tbody>
                        @forelse($order->payments as $payment)
                            <tr>
                                <td class="small">{{ $payment->paid_at->format('d M Y H:i') }}</td>
                                <td><span class="badge bg-light text-dark border">{{ $payment->type }}</span></td>
                                <td>{{ strtoupper($payment->method) }}</td>
                                <td>{{ $payment->receiver?->name ?? '-' }}</td>
                                <td class="text-end fw-semibold">Rp {{ number_format($payment->amount, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted">Belum ada pembayaran tercatat.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm p-3 mb-3">
                <h5 class="fw-bold mb-2">Info Pelanggan &amp; Status</h5>
                <p class="mb-1"><strong>Pelanggan:</strong> {{ $order->customer_name }} ({{ $order->customer_phone ?: '-' }})</p>
                <p class="mb-1"><strong>Sumber:</strong> {{ $order->channel === 'whatsapp' ? 'WhatsApp' : 'Walk-in' }}</p>
                <p class="mb-1"><strong>Pengambilan:</strong> {{ $order->isPickup() ? 'Pick Up di Toko' : 'Diantar' }}</p>
                @if($order->isDelivery() && $order->shipping_address)
                    <p class="mb-1"><strong>Alamat:</strong> {{ $order->shipping_address }}</p>
                @endif
                @if($order->notes)
                    <p class="mb-2 small text-muted"><strong>Catatan:</strong> {{ $order->notes }}</p>
                @endif
                <div class="d-flex gap-2 mt-2">
                    <span class="badge bg-dark text-uppercase">{{ str_replace('_', ' ', $order->status) }}</span>
                    <span class="badge {{ $order->payment_status === 'paid' ? 'bg-success' : ($order->payment_status === 'partial' ? 'bg-warning text-dark' : 'bg-danger') }} text-uppercase">{{ $order->payment_status }}</span>
                </div>
            </div>

            @if($order->status !== 'cancelled' && $order->remaining_amount > 0)
                <div class="card border-0 shadow-sm p-3 mb-3">
                    <h5 class="fw-bold mb-2">Catat Pelunasan / DP</h5>
                    <div class="small text-danger mb-2">Sisa Tagihan: <strong>Rp {{ number_format($order->remaining_amount, 0, ',', '.') }}</strong></div>
                    <form action="{{ route('admin.orders.payments.store', $order) }}" method="POST">
                        @csrf
                        <div class="mb-2">
                            <label class="form-label small mb-1">Nominal (Rp)</label>
                            <input type="number" name="amount" class="form-control" min="1" max="{{ $order->remaining_amount }}" value="{{ $order->remaining_amount }}" required>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small mb-1">Metode</label>
                            <select name="method" class="form-select" required>
                                <option value="cash">Cash</option>
                                <option value="transfer">Transfer Bank</option>
                                <option value="qris">QRIS</option>
                            </select>
                        </div>
                        <div class="mb-2">
                            <input type="text" name="notes" class="form-control form-control-sm" placeholder="Catatan pembayaran (opsional)">
                        </div>
                        <button type="submit" class="btn btn-success w-100">Simpan Pembayaran</button>
                    </form>
                </div>
            @endif

            @if(in_array($order->status, ['new', 'in_progress', 'ready']))
                <div class="card border-0 shadow-sm p-3">
                    <h5 class="fw-bold mb-3">Proses Pesanan</h5>

                    @if($order->status === 'new')
                        <form action="{{ route('admin.orders.status', $order) }}" method="POST" class="mb-2">
                            @csrf @method('PATCH')
                            <input type="hidden" name="status" value="in_progress">
                            <button type="submit" class="btn btn-primary w-100">Mulai Kerjakan</button>
                        </form>
                    @endif

                    @if(in_array($order->status, ['new', 'in_progress']))
                        <form action="{{ route('admin.orders.status', $order) }}" method="POST" class="mb-2">
                            @csrf @method('PATCH')
                            <input type="hidden" name="status" value="ready">
                            <button type="submit" class="btn btn-info text-dark w-100">Tandai Siap Diambil/Kirim</button>
                        </form>
                    @endif

                    @if($order->status === 'ready')
                        <form action="{{ route('admin.orders.status', $order) }}" method="POST" class="mb-3">
                            @csrf @method('PATCH')
                            <input type="hidden" name="status" value="completed">
                            <button type="submit" class="btn btn-success w-100" @disabled($order->payment_status !== 'paid')>
                                Selesaikan Pesanan {{ $order->payment_status !== 'paid' ? '(Wajib Lunas)' : '' }}
                            </button>
                        </form>
                    @endif

                    <form action="{{ route('admin.orders.cancel', $order) }}" method="POST" onsubmit="return confirm('Batalkan pesanan dan kembalikan stok barang fisik?')">
                        @csrf
                        <input type="text" name="reason" class="form-control form-control-sm mb-2" placeholder="Alasan pembatalan" required>
                        <button type="submit" class="btn btn-outline-danger btn-sm w-100">Batalkan Pesanan</button>
                    </form>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
