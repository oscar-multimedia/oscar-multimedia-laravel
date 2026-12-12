<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Nota {{ $order->order_number }}</title>
</head>
<body style="margin:0; padding:24px; background-color:#f5f2eb; font-family:Arial, Helvetica, sans-serif; color:#1e1b16; font-size:14px; line-height:1.5;">
    <table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="max-width:600px; margin:0 auto; background-color:#ffffff; border:1px solid #e2d9cb; border-radius:10px; overflow:hidden;">
        <tr>
            <td style="background-color:#e8b535; padding:18px 24px; color:#1e1b16;">
                <strong style="font-size:18px;">Oscar Multimedia</strong><br>
                <span style="font-size:12px;">Mau Cetak Apa Saja Bisa</span>
            </td>
        </tr>
        <tr>
            <td style="padding:24px;">
                <p style="margin:0 0 12px;">Halo <strong>{{ $order->customer_name }}</strong>,</p>
                <p style="margin:0 0 16px;">
                    @if($mailType === 'payment_approved')
                        Pembayaran Anda untuk pesanan <strong>{{ $order->order_number }}</strong> telah diverifikasi oleh tim kami.
                    @else
                        Terima kasih telah memesan di Oscar Multimedia. Berikut ringkasan pesanan Anda dengan nomor <strong>{{ $order->order_number }}</strong>:
                    @endif
                </p>

                <table width="100%" cellpadding="8" cellspacing="0" style="border-collapse:collapse; border:1px solid #ece7dd; margin-bottom:16px; font-size:13px;">
                    <thead>
                        <tr style="background-color:#faf7f2; text-align:left;">
                            <th style="border-bottom:1px solid #e2d9cb;">Item</th>
                            <th style="border-bottom:1px solid #e2d9cb; text-align:center;">Qty</th>
                            <th style="border-bottom:1px solid #e2d9cb; text-align:right;">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($order->items as $item)
                            <tr>
                                <td style="border-bottom:1px solid #f1ede4;">
                                    <strong>{{ $item->product_name }}</strong>
                                    @if(!empty($item->selected_options))
                                        <br><span style="color:#8c6310; font-size:12px;">{{ \App\Models\OrderItem::formatOptionsList($item->selected_options) }}</span>
                                    @endif
                                    @if($item->notes)
                                        <br><span style="color:#6e665b; font-size:12px;">{{ $item->notes }}</span>
                                    @endif
                                </td>
                                <td style="border-bottom:1px solid #f1ede4; text-align:center;">{{ $item->quantity }}</td>
                                <td style="border-bottom:1px solid #f1ede4; text-align:right;">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <table width="100%" cellpadding="4" cellspacing="0" style="font-size:13px; margin-bottom:20px;">
                    <tr>
                        <td style="color:#6e665b;">Total Tagihan</td>
                        <td style="text-align:right;"><strong>Rp {{ number_format($order->total, 0, ',', '.') }}</strong></td>
                    </tr>
                    <tr>
                        <td style="color:#6e665b;">Sudah Dibayar</td>
                        <td style="text-align:right;">Rp {{ number_format($order->paid_amount, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td style="color:#8c6310;"><strong>Sisa Tagihan</strong></td>
                        <td style="text-align:right; color:#8c6310;"><strong>Rp {{ number_format($order->remaining_amount, 0, ',', '.') }}</strong></td>
                    </tr>
                </table>

                <p style="margin:0 0 20px; text-align:center;">
                    <a href="{{ route('customer.orders.show', $order) }}"
                       style="display:inline-block; background-color:#e8b535; color:#1e1b16; text-decoration:none; font-weight:bold; padding:10px 20px; border-radius:6px;">
                        Lihat Status &amp; Detail Pesanan
                    </a>
                </p>

                <p style="margin:0; font-size:12px; color:#6e665b;">
                    Jika ada pertanyaan, Anda dapat membalas email ini atau menghubungi admin melalui WhatsApp pada halaman detail pesanan.
                </p>
            </td>
        </tr>
    </table>
</body>
</html>
