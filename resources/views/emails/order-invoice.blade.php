@php
    $rawTitle = trim((string) ($profile?->judul ?? ''));
    if (str_contains($rawTitle, ' - ')) {
        [$storeName, $storeSlogan] = array_map('trim', explode(' - ', $rawTitle, 2));
    } else {
        $storeName = $rawTitle !== '' ? $rawTitle : 'Oscar Multimedia';
        $storeSlogan = 'Mau Cetak Apa Saja Bisa';
    }

    $payStampText = match (true) {
        $order->status === 'cancelled' => 'DIBATALKAN',
        $order->payment_status === 'paid' => 'LUNAS',
        $order->payment_status === 'partial' => 'BELUM LUNAS (DP)',
        default => 'BELUM BAYAR',
    };

    [$stampBg, $stampBorder, $stampColor] = match (true) {
        $order->status === 'cancelled' => ['#FDECEC', '#F2BABA', '#B93232'],
        $order->payment_status === 'paid' => ['#E8F6EE', '#A8DFBE', '#1B7A46'],
        default => ['#FDF6E4', '#E9CE8B', '#8C6310'],
    };

    $kasirLabel = $order->creator?->name ?? ($order->channel === 'website' ? 'Website' : 'Admin');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nota {{ $order->order_number }}</title>
</head>
<body style="margin:0; padding:24px 12px; background-color:#ECE7DE; font-family:-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Arial, sans-serif; color:#1E1B16; font-size:13.5px; line-height:1.5;">
    <table width="100%" cellpadding="0" cellspacing="0" role="presentation">
        <tr>
            <td align="center">
                <table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="max-width:640px; width:100%; background-color:#FFFFFF; border:1px solid #E2D9CB; border-radius:12px; overflow:hidden;">
                    {{-- Aksen Emas Atas --}}
                    <tr>
                        <td colspan="2" style="height:6px; background-color:#D9A426; font-size:0; line-height:0;">&nbsp;</td>
                    </tr>

                    {{-- Header Nota 2 Kolom --}}
                    <tr>
                        <td style="padding:22px 24px 16px; border-bottom:1px solid #EFE9DF; vertical-align:top;">
                            <table width="100%" cellpadding="0" cellspacing="0" role="presentation">
                                <tr>
                                    <td style="width:62%; vertical-align:middle; padding-right:12px;">
                                        <table cellpadding="0" cellspacing="0" role="presentation">
                                            <tr>
                                                <td style="vertical-align:middle; padding-right:12px;">
                                                    @php
                                                        if (!empty($profile?->logo)) {
                                                            $emailLogoUrl = cloudinary_url($profile->logo, 'w_240,h_100,c_limit,f_png,q_auto:eco');
                                                        } elseif (isset($message) && file_exists(public_path('logo_oscar_old.png'))) {
                                                            $emailLogoUrl = $message->embed(public_path('logo_oscar_old.png'));
                                                        } else {
                                                            $emailLogoUrl = asset('logo_oscar_old.png');
                                                        }
                                                    @endphp
                                                    <img src="{{ $emailLogoUrl }}"
                                                         alt="{{ $storeName }}"
                                                         style="display:block; height:42px; width:auto; max-width:130px; object-fit:contain;">
                                                </td>
                                                <td style="vertical-align:middle;">
                                                    <div style="font-size:18px; font-weight:800; color:#1E1B16; line-height:1.25;">{{ $storeName }}</div>
                                                    <div style="font-size:12px; color:#6E665B; margin-top:2px;">{{ $storeSlogan }}</div>
                                                    @if(!empty($kontak) && ($kontak->alamat || $kontak->email))
                                                        <div style="font-size:11.5px; color:#6E665B; margin-top:4px;">
                                                            {{ $kontak->alamat }}{{ $kontak->alamat && $kontak->email ? ' | ' : '' }}{{ $kontak->email }}
                                                        </div>
                                                    @endif
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                    <td style="width:38%; vertical-align:top; text-align:right;">
                                        <div style="font-size:10px; font-weight:700; text-transform:uppercase; letter-spacing:0.6px; color:#6E665B;">Nota Transaksi</div>
                                        <div style="font-family:Consolas, 'Courier New', monospace; font-size:14.5px; font-weight:700; color:#1E1B16; margin-top:2px;">{{ $order->order_number }}</div>
                                        <div style="font-size:11.5px; color:#6E665B; margin-top:2px; margin-bottom:8px;">
                                            {{ $order->created_at?->format('d M Y, H:i') }} WIB
                                        </div>
                                        <span style="display:inline-block; padding:4px 10px; border-radius:999px; font-size:11px; font-weight:700; letter-spacing:0.3px; background-color:{{ $stampBg }}; border:1px solid {{ $stampBorder }}; color:{{ $stampColor }};">
                                            {{ $payStampText }}
                                        </span>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Banner Sapaan Kontekstual --}}
                    <tr>
                        <td style="padding:12px 24px; background-color:#FAF7F2; border-bottom:1px solid #EFE9DF; font-size:13px; color:#1E1B16;">
                            Halo <strong>{{ $order->customer_name }}</strong>,
                            @if($mailType === 'payment_approved')
                                pembayaran Anda untuk pesanan <strong>{{ $order->order_number }}</strong> telah diverifikasi dan disetujui tim kami.
                            @else
                                terima kasih telah memesan di <strong>{{ $storeName }}</strong>. Berikut nota ringkasan pesanan Anda.
                            @endif
                        </td>
                    </tr>

                    {{-- Grid Informasi 2 Kolom --}}
                    <tr>
                        <td style="padding:14px 24px; background-color:#FCFBF8; border-bottom:1px solid #EFE9DF;">
                            <table width="100%" cellpadding="0" cellspacing="0" role="presentation">
                                <tr>
                                    <td style="width:52%; vertical-align:top; padding-right:12px; font-size:12.5px;">
                                        <div style="font-size:10px; font-weight:700; text-transform:uppercase; letter-spacing:0.5px; color:#6E665B; margin-bottom:4px;">Kepada Pelanggan</div>
                                        <div style="font-weight:700; color:#1E1B16;">{{ $order->customer_name }}</div>
                                        <div style="color:#6E665B;">No. WA / HP {{ $order->customer_phone ?: '-' }}</div>
                                        @if($order->isDelivery() && $order->shipping_address)
                                            <div style="color:#6E665B; margin-top:2px;">Alamat {{ $order->shipping_address }}</div>
                                        @endif
                                    </td>
                                    <td style="width:48%; vertical-align:top; text-align:right; font-size:12.5px;">
                                        <div style="font-size:10px; font-weight:700; text-transform:uppercase; letter-spacing:0.5px; color:#6E665B; margin-bottom:4px;">Detail Transaksi</div>
                                        <div style="color:#1E1B16;">Layanan <strong>{{ $order->isPickup() ? 'Di Toko' : 'Diantar' }}</strong></div>
                                        <div style="color:#6E665B;">Sumber {{ $order->channelLabel() }}</div>
                                        <div style="color:#6E665B;">Kasir {{ $kasirLabel }}</div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Tabel Rincian Item 4 Kolom --}}
                    <tr>
                        <td style="padding:18px 24px 8px;">
                            <table width="100%" cellpadding="8" cellspacing="0" style="border-collapse:collapse; font-size:12.5px;">
                                <thead>
                                    <tr style="background-color:#FAF7F2;">
                                        <th align="left" style="width:46%; border-top:1px solid #E2D9CB; border-bottom:1px solid #E2D9CB; font-size:11px; text-transform:uppercase; color:#6E665B;">Item &amp; Keterangan</th>
                                        <th align="right" style="border-top:1px solid #E2D9CB; border-bottom:1px solid #E2D9CB; font-size:11px; text-transform:uppercase; color:#6E665B; white-space:nowrap;">Harga</th>
                                        <th align="center" style="border-top:1px solid #E2D9CB; border-bottom:1px solid #E2D9CB; font-size:11px; text-transform:uppercase; color:#6E665B; white-space:nowrap;">Qty</th>
                                        <th align="right" style="border-top:1px solid #E2D9CB; border-bottom:1px solid #E2D9CB; font-size:11px; text-transform:uppercase; color:#6E665B; white-space:nowrap;">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($order->items as $item)
                                        <tr>
                                            <td style="border-bottom:1px solid #EFE9DF; vertical-align:top;">
                                                <div style="font-weight:600; color:#1E1B16;">{{ $item->product_name }}</div>
                                                @if(!empty($item->selected_options))
                                                    <div style="font-size:11.5px; color:#8C6310; margin-top:2px;">{{ \App\Models\OrderItem::formatOptionsList($item->selected_options) }}</div>
                                                @endif
                                                @if($item->notes)
                                                    <div style="font-size:11.5px; color:#6E665B; margin-top:2px;">{{ $item->notes }}</div>
                                                @endif
                                            </td>
                                            <td align="right" style="border-bottom:1px solid #EFE9DF; vertical-align:top; white-space:nowrap;">Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                                            <td align="center" style="border-bottom:1px solid #EFE9DF; vertical-align:top; white-space:nowrap;">{{ $item->quantity }}</td>
                                            <td align="right" style="border-bottom:1px solid #EFE9DF; vertical-align:top; font-weight:600; white-space:nowrap;">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </td>
                    </tr>

                    {{-- Bagian Bawah 2 Kolom: Catatan & Riwayat Pembayaran + Ringkasan Total --}}
                    <tr>
                        <td style="padding:12px 24px 20px;">
                            <table width="100%" cellpadding="0" cellspacing="0" role="presentation">
                                <tr>
                                    <td style="width:52%; vertical-align:top; padding-right:16px; font-size:12px; color:#6E665B;">
                                        @if($order->notes)
                                            <div style="background-color:#FAF7F2; border:1px solid #E2D9CB; border-radius:8px; padding:9px 11px; margin-bottom:10px;">
                                                <div style="font-weight:700; color:#1E1B16; margin-bottom:2px;">Catatan Pesanan</div>
                                                <div>{{ $order->notes }}</div>
                                            </div>
                                        @endif

                                        <div>
                                            <div style="font-weight:700; color:#1E1B16; margin-bottom:4px;">Riwayat Pembayaran</div>
                                            @forelse($order->payments as $payment)
                                                @php
                                                    $payTypeLabel = match ($payment->type) {
                                                        'full' => 'Lunas',
                                                        'down_payment' => 'DP',
                                                        'settlement' => 'Pelunasan',
                                                        default => $payment->type,
                                                    };
                                                @endphp
                                                <div style="margin-bottom:3px;">
                                                    &bull; {{ $payment->paid_at?->format('d/m H:i') }} ({{ strtoupper($payment->method) }})
                                                    <strong style="color:#1E1B16;">Rp {{ number_format($payment->amount, 0, ',', '.') }}</strong> ({{ $payTypeLabel }})
                                                </div>
                                            @empty
                                                <div>Belum ada pembayaran yang tercatat.</div>
                                            @endforelse
                                        </div>
                                    </td>
                                    <td style="width:48%; vertical-align:top;">
                                        <table width="100%" cellpadding="4" cellspacing="0" role="presentation" style="font-size:12.5px; background-color:#FCFBF8; border:1px solid #EFE9DF; border-radius:8px; padding:8px 12px;">
                                            <tr>
                                                <td style="color:#6E665B;">Subtotal</td>
                                                <td align="right" style="white-space:nowrap;">Rp {{ number_format($order->subtotal, 0, ',', '.') }}</td>
                                            </tr>
                                            @if($order->discount > 0)
                                                <tr>
                                                    <td style="color:#1B7A46;">Diskon</td>
                                                    <td align="right" style="color:#1B7A46; white-space:nowrap;">- Rp {{ number_format($order->discount, 0, ',', '.') }}</td>
                                                </tr>
                                            @endif
                                            @if($order->shipping_cost > 0)
                                                <tr>
                                                    <td style="color:#6E665B;">Ongkos Kirim</td>
                                                    <td align="right" style="white-space:nowrap;">Rp {{ number_format($order->shipping_cost, 0, ',', '.') }}</td>
                                                </tr>
                                            @endif
                                            <tr>
                                                <td style="border-top:1px solid #E2D9CB; padding-top:8px; font-weight:700; color:#1E1B16;">Total Tagihan</td>
                                                <td align="right" style="border-top:1px solid #E2D9CB; padding-top:8px; font-weight:800; color:#1E1B16; white-space:nowrap;">Rp {{ number_format($order->total, 0, ',', '.') }}</td>
                                            </tr>
                                            <tr>
                                                <td style="color:#6E665B;">Sudah Dibayar</td>
                                                <td align="right" style="white-space:nowrap;">Rp {{ number_format($order->paid_amount, 0, ',', '.') }}</td>
                                            </tr>
                                            <tr>
                                                <td style="font-weight:700; color:#8C6310;">Sisa Tagihan</td>
                                                <td align="right" style="font-weight:700; color:#8C6310; white-space:nowrap;">Rp {{ number_format($order->remaining_amount, 0, ',', '.') }}</td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- CTA & Footer Nota --}}
                    <tr>
                        <td style="padding:18px 24px; background-color:#FAF7F2; border-top:1px solid #EFE9DF; text-align:center;">
                            <div style="margin-bottom:14px;">
                                <a href="{{ route('customer.orders.show', $order) }}"
                                   style="display:inline-block; background-color:#D9A426; border:1px solid #C4921E; color:#1E1B16; text-decoration:none; font-weight:700; font-size:13px; padding:10px 22px; border-radius:8px;">
                                    Lihat Status &amp; Detail Pesanan
                                </a>
                            </div>
                            <div style="font-size:11.5px; color:#6E665B; margin-bottom:4px;">
                                Terima kasih atas kepercayaan Anda. Nota ini merupakan bukti transaksi resmi <strong>{{ $storeName }}</strong>.
                            </div>
                            <div style="font-size:11.5px; color:#6E665B;">
                                Jika ada pertanyaan, Anda dapat membalas email ini atau menghubungi admin melalui WhatsApp pada halaman detail pesanan.
                            </div>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
