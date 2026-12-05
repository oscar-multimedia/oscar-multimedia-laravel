<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nota {{ $order->order_number }}</title>
    <link rel="stylesheet" href="{{ asset('css/bootstrap.min.css') }}">
    <style>
        body { background: #f8fafc; font-size: 14px; }
        .receipt-box { max-width: 680px; margin: 24px auto; background: #fff; padding: 28px; border: 1px solid #e2e8f0; border-radius: 8px; }
        @media print {
            body { background: #fff; }
            .no-print { display: none !important; }
            .receipt-box { border: none; margin: 0; padding: 0; max-width: 100%; }
        }
    </style>
</head>
<body>
    <div class="receipt-box">
        <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-3">
            <div>
                <h4 class="fw-bold mb-1">{{ $profile?->judul ?? 'Oscar Multimedia' }}</h4>
                <div class="text-muted small">Digital Printing &bull; Desain Grafis &bull; Computer Services</div>
            </div>
            <div class="text-end">
                <div class="fw-bold">{{ $order->order_number }}</div>
                <div class="small text-muted">{{ $order->created_at->format('d/m/Y H:i') }}</div>
            </div>
        </div>

        <div class="row mb-3 small">
            <div class="col-6">
                <div><strong>Pelanggan:</strong> {{ $order->customer_name }}</div>
                <div><strong>No. HP:</strong> {{ $order->customer_phone ?: '-' }}</div>
            </div>
            <div class="col-6 text-end">
                <div><strong>Pengambilan:</strong> {{ $order->isPickup() ? 'Ambil di Toko' : 'Diantar' }}</div>
                <div><strong>Kasir:</strong> {{ $order->creator?->name ?? 'Admin' }}</div>
            </div>
        </div>

        <table class="table table-sm table-bordered mb-3">
            <thead class="table-light">
                <tr><th>Item</th><th class="text-end">Harga</th><th class="text-center">Qty</th><th class="text-end">Subtotal</th></tr>
            </thead>
            <tbody>
                @foreach($order->items as $item)
                    <tr>
                        <td>
                            {{ $item->product_name }}
                            @if($item->notes)<div class="small text-muted">{{ $item->notes }}</div>@endif
                        </td>
                        <td class="text-end">Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                        <td class="text-center">{{ $item->quantity }}</td>
                        <td class="text-end">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="row justify-content-end">
            <div class="col-md-6">
                <div class="d-flex justify-content-between"><span>Subtotal</span><span>Rp {{ number_format($order->subtotal, 0, ',', '.') }}</span></div>
                @if($order->discount > 0)
                    <div class="d-flex justify-content-between"><span>Diskon</span><span>- Rp {{ number_format($order->discount, 0, ',', '.') }}</span></div>
                @endif
                @if($order->shipping_cost > 0)
                    <div class="d-flex justify-content-between"><span>Ongkos Kirim</span><span>Rp {{ number_format($order->shipping_cost, 0, ',', '.') }}</span></div>
                @endif
                <div class="d-flex justify-content-between fw-bold border-top pt-1 mt-1"><span>Total</span><span>Rp {{ number_format($order->total, 0, ',', '.') }}</span></div>
                <div class="d-flex justify-content-between"><span>Dibayar</span><span>Rp {{ number_format($order->paid_amount, 0, ',', '.') }}</span></div>
                <div class="d-flex justify-content-between fw-bold"><span>Sisa Tagihan</span><span>Rp {{ number_format($order->remaining_amount, 0, ',', '.') }}</span></div>
            </div>
        </div>

        <div class="mt-4 d-flex gap-2 no-print">
            <button type="button" onclick="window.print()" class="btn btn-dark">Cetak Nota</button>
            <a href="{{ route('admin.orders.show', $order) }}" class="btn btn-outline-secondary">Kembali</a>
        </div>
    </div>
</body>
</html>
