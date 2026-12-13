<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nota {{ $order->order_number }} - {{ \Illuminate\Support\Str::before($profile?->judul ?? 'Oscar Multimedia', ' - ') }}</title>
    <link rel="icon" href="{{ !empty($profile?->logo) ? cloudinary_url($profile->logo) : asset('logo_oscar_old.ico') }}">
    <link rel="stylesheet" href="{{ asset('css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/bootstrap-icons.min.css') }}">
    <style id="dynamicPagePrintStyle">@page { size: auto; margin: 10mm; }</style>
    <style>
        :root {
            --r-bg: #ECE7DE;
            --r-surface: #FFFFFF;
            --r-soft: #FAF7F2;
            --r-soft-2: #FCFBF8;
            --r-border: #E2D9CB;
            --r-divider: #EFE9DF;
            --r-text: #1E1B16;
            --r-muted: #6E665B;
            --r-gold: #D9A426;
            --r-gold-hover: #C4921E;
            --r-gold-soft: #FDF6E4;
            --r-gold-border: #E9CE8B;
            --r-gold-text: #8C6310;
            --r-success-bg: #E8F6EE;
            --r-success-text: #1B7A46;
            --r-success-border: #A8DFBE;
            --r-danger-bg: #FDECEC;
            --r-danger-text: #B93232;
            --r-danger-border: #F2BABA;
        }

        * { box-sizing: border-box; }
        body {
            margin: 0;
            background: var(--r-bg);
            color: var(--r-text);
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            font-size: 13.5px;
            line-height: 1.5;
        }

        .receipt-stage {
            max-width: 760px;
            margin: 24px auto 48px;
            padding: 0 16px;
        }

        .receipt-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 14px;
        }

        .mode-switch {
            display: inline-flex;
            background: var(--r-surface);
            border: 1px solid var(--r-border);
            border-radius: 9px;
            padding: 3px;
            gap: 3px;
        }

        .mode-btn {
            border: none;
            background: transparent;
            color: var(--r-muted);
            font-size: 0.79rem;
            font-weight: 600;
            padding: 6px 12px;
            border-radius: 6px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            cursor: pointer;
        }

        .mode-btn.active {
            background: var(--r-text);
            color: #FFFFFF;
        }

        .btn-receipt-primary {
            background: var(--r-gold);
            border: 1px solid var(--r-gold-hover);
            color: var(--r-text);
            font-weight: 600;
            font-size: 0.8125rem;
            border-radius: 8px;
            padding: 0.45rem 0.95rem;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            text-decoration: none;
            cursor: pointer;
        }
        .btn-receipt-primary:hover { background: var(--r-gold-hover); color: var(--r-text); }

        .btn-receipt-secondary {
            background: var(--r-surface);
            border: 1px solid var(--r-border);
            color: var(--r-text);
            font-weight: 500;
            font-size: 0.8125rem;
            border-radius: 8px;
            padding: 0.45rem 0.9rem;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            text-decoration: none;
            cursor: pointer;
        }
        .btn-receipt-secondary:hover { background: var(--r-soft); color: var(--r-text); }

        /* ==================== KONSEP 1: NOTA RESMI HANGAT ==================== */
        .invoice-paper {
            background: var(--r-surface);
            border: 1px solid var(--r-border);
            border-radius: 12px;
            box-shadow: 0 12px 32px rgba(30, 27, 22, 0.08);
            overflow: hidden;
        }

        .invoice-accent-top {
            height: 6px;
            background: linear-gradient(90deg, var(--r-gold), var(--r-gold-border));
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .invoice-head {
            padding: 22px 26px 16px;
            border-bottom: 1px solid var(--r-divider);
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 18px;
            flex-wrap: wrap;
        }

        .brand-wrap {
            display: flex;
            align-items: center;
            gap: 13px;
            max-width: 62%;
        }

        .brand-logo-img {
            height: 44px;
            width: auto;
            max-width: 130px;
            object-fit: contain;
            flex-shrink: 0;
        }

        .brand-monogram {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            background: #1E1B16;
            color: var(--r-gold);
            border: 1px solid var(--r-gold-border);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 1.1rem;
            flex-shrink: 0;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .brand-title { font-size: 1.15rem; font-weight: 800; margin: 0; letter-spacing: -0.01em; }
        .brand-sub { font-size: 0.76rem; color: var(--r-muted); margin-top: 2px; }

        .doc-meta { text-align: right; }
        .doc-label {
            font-size: 0.68rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: var(--r-gold-text);
        }
        .doc-number {
            font-size: 1.02rem;
            font-weight: 700;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            margin: 2px 0;
        }

        .stamp {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 0.71rem;
            font-weight: 800;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            padding: 3px 10px;
            border-radius: 6px;
            border: 1.5px solid;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .stamp-paid { color: var(--r-success-text); background: var(--r-success-bg); border-color: var(--r-success-border); }
        .stamp-dp { color: var(--r-danger-text); background: var(--r-danger-bg); border-color: var(--r-danger-border); }
        .stamp-cancelled { color: var(--r-danger-text); background: var(--r-danger-bg); border-color: var(--r-danger-border); }

        .invoice-meta-grid {
            display: grid;
            grid-template-columns: 1.15fr 0.85fr;
            gap: 16px;
            padding: 14px 26px;
            background: var(--r-soft-2);
            border-bottom: 1px solid var(--r-divider);
            font-size: 0.81rem;
        }

        .meta-cap {
            font-size: 0.68rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--r-muted);
            margin-bottom: 4px;
        }

        .invoice-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.83rem;
        }
        .invoice-table th {
            padding: 9px 26px;
            font-size: 0.71rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: var(--r-muted);
            background: var(--r-soft);
            border-bottom: 1px solid var(--r-border);
            text-align: left;
        }
        .invoice-table td {
            padding: 11px 26px;
            border-bottom: 1px solid var(--r-divider);
            vertical-align: top;
        }
        .tnum { font-variant-numeric: tabular-nums; }

        .invoice-bottom {
            padding: 16px 26px 20px;
            display: grid;
            grid-template-columns: 1.1fr 0.9fr;
            gap: 20px;
            align-items: start;
        }

        .note-box {
            background: var(--r-soft);
            border: 1px dashed var(--r-border);
            border-radius: 8px;
            padding: 9px 11px;
            font-size: 0.77rem;
            color: var(--r-muted);
        }

        .totals-box {
            background: var(--r-soft-2);
            border: 1px solid var(--r-border);
            border-radius: 10px;
            padding: 12px 14px;
            font-size: 0.82rem;
        }
        .t-line { display: flex; justify-content: space-between; margin-bottom: 4px; color: var(--r-muted); }
        .t-line.disc { color: var(--r-success-text); }
        .t-line.grand {
            margin-top: 7px;
            padding-top: 7px;
            border-top: 1px solid var(--r-border);
            font-weight: 800;
            font-size: 0.96rem;
            color: var(--r-text);
        }
        .t-line.remain {
            margin-top: 6px;
            margin-bottom: 0;
            padding: 6px 9px;
            border-radius: 6px;
            background: var(--r-gold-soft);
            font-weight: 700;
            color: var(--r-text);
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .sign-strip {
            margin: 0 26px 20px;
            padding-top: 14px;
            border-top: 1px solid var(--r-divider);
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 16px;
            font-size: 0.75rem;
            color: var(--r-muted);
        }
        .sign-box { text-align: center; min-width: 135px; }
        .sign-space { height: 38px; border-bottom: 1px solid #C8BFB0; margin-bottom: 4px; }

        /* ==================== MODE 2: STRUK THERMAL 80MM ==================== */
        .thermal-wrap {
            display: none;
            justify-content: center;
        }
        body.thermal-mode .invoice-paper { display: none; }
        body.thermal-mode .thermal-wrap { display: flex; }

        .thermal-paper {
            width: 316px;
            background: #FFFFFF;
            border: 1px solid var(--r-border);
            border-radius: 6px;
            box-shadow: 0 10px 28px rgba(0, 0, 0, 0.09);
            padding: 16px 14px;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 12px;
            color: #111111;
            line-height: 1.42;
        }
        .th-dash { border-top: 1px dashed #666666; margin: 8px 0; }
        .th-row { display: flex; justify-content: space-between; gap: 8px; }
        .th-center { text-align: center; }

        @media (max-width: 767.98px) {
            .brand-wrap { max-width: 100%; }
            .doc-meta { text-align: left; }
            .invoice-head, .invoice-meta-grid, .invoice-bottom { padding-left: 16px; padding-right: 16px; }
            .invoice-table th, .invoice-table td { padding: 9px 14px; }
            .sign-strip { margin-left: 16px; margin-right: 16px; flex-direction: column; align-items: stretch; }
            .invoice-meta-grid, .invoice-bottom { grid-template-columns: 1fr; }
        }

        /* ==================== PRINT MEDIA RULES ==================== */
        @media print {
            body { background: #FFFFFF !important; }
            .no-print { display: none !important; }
            .receipt-stage { margin: 0 !important; padding: 0 !important; max-width: 100% !important; }
            .invoice-paper {
                border: none !important;
                border-radius: 0 !important;
                box-shadow: none !important;
            }
            body.thermal-mode .thermal-wrap {
                display: block !important;
            }
            body.thermal-mode .thermal-paper {
                width: 72mm !important;
                max-width: 100% !important;
                margin: 0 auto !important;
                padding: 0 !important;
                border: none !important;
                border-radius: 0 !important;
                box-shadow: none !important;
                font-size: 11px !important;
            }
        }
    </style>
</head>
<body>
    @php
        $rawTitle = trim((string) ($profile?->judul ?? ''));
        if (str_contains($rawTitle, ' - ')) {
            [$storeName, $storeSlogan] = array_map('trim', explode(' - ', $rawTitle, 2));
        } else {
            $storeName = $rawTitle !== '' ? $rawTitle : 'Oscar Multimedia';
            $storeSlogan = 'Mau Cetak Apa Saja Bisa';
        }
        $payStampClass = match (true) {
            $order->status === 'cancelled' => 'stamp-cancelled',
            $order->payment_status === 'paid' => 'stamp-paid',
            default => 'stamp-dp',
        };
        $payStampText = match (true) {
            $order->status === 'cancelled' => 'DIBATALKAN',
            $order->payment_status === 'paid' => 'LUNAS',
            $order->payment_status === 'partial' => 'BELUM LUNAS (DP)',
            default => 'BELUM BAYAR',
        };
        $payStampIcon = match (true) {
            $order->status === 'cancelled' => 'bi-x-octagon-fill',
            $order->payment_status === 'paid' => 'bi-check-circle-fill',
            default => 'bi-clock-history',
        };
    @endphp

    <div class="receipt-stage">

        {{-- Toolbar Kontrol Cetak (Tersembunyi saat diprint) --}}
        <div class="receipt-toolbar no-print">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <a href="{{ route('admin.orders.show', $order) }}" class="btn-receipt-secondary">
                    <i class="bi bi-arrow-left"></i>
                    <span>Kembali</span>
                </a>
                <div class="mode-switch" role="group" aria-label="Pilih format cetak nota">
                    <button type="button" id="btnModeInvoice" class="mode-btn active" onclick="setReceiptMode('invoice')">
                        <i class="bi bi-file-earmark-text"></i>
                        <span>Nota Resmi A4/A5</span>
                    </button>
                    <button type="button" id="btnModeThermal" class="mode-btn" onclick="setReceiptMode('thermal')">
                        <i class="bi bi-receipt"></i>
                        <span>Struk Thermal 80mm</span>
                    </button>
                </div>
            </div>

            <button type="button" onclick="window.print()" class="btn-receipt-primary">
                <i class="bi bi-printer"></i>
                <span id="printBtnLabel">Cetak Nota</span>
            </button>
        </div>

        {{-- MODE 1: NOTA RESMI MODERN (KONSEP 1 — WARM CREAM & GOLD) --}}
        <div id="receiptInvoiceView" class="invoice-paper">
            <div class="invoice-accent-top"></div>

            <div class="invoice-head">
                <div class="brand-wrap">
                    @php
                        $receiptLogoUrl = !empty($profile?->logo)
                            ? cloudinary_url($profile->logo, 'w_240,h_100,c_limit,f_webp,q_auto:eco')
                            : asset('logo_oscar_old.png');
                    @endphp
                    <img src="{{ $receiptLogoUrl }}" alt="{{ $storeName }}" class="brand-logo-img">
                    <div>
                        <h1 class="brand-title">{{ $storeName }}</h1>
                        <div class="brand-sub">{{ $storeSlogan }}</div>
                        @if($kontak && ($kontak->alamat || $kontak->email))
                            <div class="brand-sub">
                                {{ $kontak->alamat }}{{ $kontak->alamat && $kontak->email ? ' | ' : '' }}{{ $kontak->email }}
                            </div>
                        @endif
                    </div>
                </div>

                <div class="doc-meta">
                    <div class="doc-label">Nota Transaksi</div>
                    <div class="doc-number">{{ $order->order_number }}</div>
                    <div class="mb-2" style="font-size: 0.75rem; color: var(--r-muted);">
                        {{ $order->created_at->format('d M Y, H:i') }} WIB
                    </div>
                    <span class="stamp {{ $payStampClass }}">
                        <i class="bi {{ $payStampIcon }}"></i>
                        <span>{{ $payStampText }}</span>
                    </span>
                </div>
            </div>

            <div class="invoice-meta-grid">
                <div>
                    <div class="meta-cap">Kepada Pelanggan</div>
                    <div class="fw-bold">{{ $order->customer_name }}</div>
                    <div style="color: var(--r-muted);">No. WA / HP: {{ $order->customer_phone ?: '-' }}</div>
                    @if($order->isDelivery() && $order->shipping_address)
                        <div style="color: var(--r-muted);">Alamat: {{ $order->shipping_address }}</div>
                    @endif
                </div>
                <div class="text-sm-end">
                    <div class="meta-cap">Detail Transaksi</div>
                    <div>Layanan: <strong>{{ $order->isPickup() ? 'Di Toko' : 'Diantar' }}</strong></div>
                    <div style="color: var(--r-muted);">Sumber: {{ $order->channelLabel() }}</div>
                    <div style="color: var(--r-muted);">Kasir: {{ $order->creator?->name ?? ($order->channel === 'website' ? 'Website' : 'Admin') }}</div>
                </div>
            </div>

            <div class="table-responsive">
                <table class="invoice-table">
                    <thead>
                        <tr>
                            <th style="width: 48%;">Item &amp; Keterangan</th>
                            <th class="text-end text-nowrap">Harga</th>
                            <th class="text-center text-nowrap">Qty</th>
                            <th class="text-end text-nowrap">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($order->items as $item)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $item->product_name }}</div>
                                    @if(!empty($item->selected_options))
                                        <div style="font-size: 0.74rem; color: var(--r-gold-text);">{{ \App\Models\OrderItem::formatOptionsList($item->selected_options) }}</div>
                                    @endif
                                    @if($item->notes)
                                        <div style="font-size: 0.75rem; color: var(--r-muted);">{{ $item->notes }}</div>
                                    @endif
                                </td>
                                <td class="text-end tnum text-nowrap">Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                                <td class="text-center tnum text-nowrap">{{ $item->quantity }}</td>
                                <td class="text-end tnum fw-semibold text-nowrap">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="invoice-bottom">
                <div class="d-flex flex-column gap-2">
                    @if($order->notes)
                        <div class="note-box">
                            <strong style="color: var(--r-text);">Catatan Pesanan:</strong><br>
                            {{ $order->notes }}
                        </div>
                    @endif

                    <div style="font-size: 0.76rem; color: var(--r-muted);">
                        <strong style="color: var(--r-text);">Riwayat Pembayaran:</strong><br>
                        @forelse($order->payments as $payment)
                            @php
                                $payTypeLabel = match ($payment->type) {
                                    'full' => 'Lunas',
                                    'down_payment' => 'DP',
                                    'settlement' => 'Pelunasan',
                                    default => $payment->type,
                                };
                            @endphp
                            &bull; {{ $payment->paid_at->format('d/m H:i') }} ({{ strtoupper($payment->method) }})
                            <span class="tnum fw-semibold" style="color: var(--r-text);">Rp {{ number_format($payment->amount, 0, ',', '.') }}</span> ({{ $payTypeLabel }})<br>
                        @empty
                            <span>Belum ada pembayaran yang tercatat.</span>
                        @endforelse
                    </div>
                </div>

                <div class="totals-box">
                    <div class="t-line">
                        <span>Subtotal</span>
                        <span class="tnum">Rp {{ number_format($order->subtotal, 0, ',', '.') }}</span>
                    </div>
                    @if($order->discount > 0)
                        <div class="t-line disc">
                            <span>Diskon</span>
                            <span class="tnum">- Rp {{ number_format($order->discount, 0, ',', '.') }}</span>
                        </div>
                    @endif
                    @if($order->shipping_cost > 0)
                        <div class="t-line">
                            <span>Ongkos Kirim</span>
                            <span class="tnum">Rp {{ number_format($order->shipping_cost, 0, ',', '.') }}</span>
                        </div>
                    @endif
                    <div class="t-line grand">
                        <span>Total Tagihan</span>
                        <span class="tnum">Rp {{ number_format($order->total, 0, ',', '.') }}</span>
                    </div>
                    <div class="t-line mt-2">
                        <span>Sudah Dibayar</span>
                        <span class="tnum">Rp {{ number_format($order->paid_amount, 0, ',', '.') }}</span>
                    </div>
                    <div class="t-line remain">
                        <span>Sisa Tagihan</span>
                        <span class="tnum">Rp {{ number_format($order->remaining_amount, 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>

            <div class="sign-strip">
                <div style="max-width: 340px;">
                    Terima kasih atas kepercayaan Anda. Nota ini merupakan bukti transaksi resmi <strong>{{ $storeName }}</strong>.
                </div>
                <div class="d-flex gap-4">
                    <div class="sign-box">
                        <div class="sign-space"></div>
                        Pelanggan
                    </div>
                    <div class="sign-box">
                        <div class="sign-space"></div>
                        Hormat Kami ({{ $order->creator?->name ?? ($order->channel === 'website' ? 'Website' : 'Admin') }})
                    </div>
                </div>
            </div>
        </div>

        {{-- MODE 2: STRUK THERMAL 80MM --}}
        <div id="receiptThermalView" class="thermal-wrap">
            <div class="thermal-paper">
                <div class="th-center">
                    <div class="fw-bold" style="font-size: 14px;">{{ strtoupper($storeName) }}</div>
                    <div style="font-size: 10.5px;">{{ $storeSlogan }}</div>
                    @if($kontak && $kontak->alamat)
                        <div style="font-size: 10.5px;">{{ $kontak->alamat }}</div>
                    @endif
                </div>

                <div class="th-dash"></div>

                <div class="th-row"><span>No:</span><span>{{ $order->order_number }}</span></div>
                <div class="th-row"><span>Tgl:</span><span>{{ $order->created_at->format('d/m/Y H:i') }}</span></div>
                <div class="th-row"><span>Plg:</span><span>{{ $order->customer_name }}</span></div>
                @if($order->customer_phone)
                    <div class="th-row"><span>WA:</span><span>{{ $order->customer_phone }}</span></div>
                @endif
                <div class="th-row"><span>Layanan:</span><span>{{ $order->isPickup() ? 'Di Toko' : 'Diantar' }}</span></div>
                <div class="th-row"><span>Kasir:</span><span>{{ $order->creator?->name ?? ($order->channel === 'website' ? 'Website' : 'Admin') }}</span></div>

                <div class="th-dash"></div>

                @foreach($order->items as $item)
                    <div class="mb-1">
                        <div class="fw-bold">{{ $item->product_name }}</div>
                        @if(!empty($item->selected_options))
                            <div style="font-size: 10.5px;">{{ \App\Models\OrderItem::formatOptionsList($item->selected_options) }}</div>
                        @endif
                        @if($item->notes)
                            <div style="font-size: 10.5px;">{{ $item->notes }}</div>
                        @endif
                        <div class="th-row">
                            <span>{{ $item->quantity }} x {{ number_format($item->unit_price, 0, ',', '.') }}</span>
                            <span>{{ number_format($item->subtotal, 0, ',', '.') }}</span>
                        </div>
                    </div>
                @endforeach

                <div class="th-dash"></div>

                <div class="th-row"><span>Subtotal</span><span>{{ number_format($order->subtotal, 0, ',', '.') }}</span></div>
                @if($order->discount > 0)
                    <div class="th-row"><span>Diskon</span><span>-{{ number_format($order->discount, 0, ',', '.') }}</span></div>
                @endif
                @if($order->shipping_cost > 0)
                    <div class="th-row"><span>Ongkir</span><span>{{ number_format($order->shipping_cost, 0, ',', '.') }}</span></div>
                @endif
                <div class="th-row fw-bold mt-1" style="font-size: 13px;">
                    <span>TOTAL</span>
                    <span>Rp {{ number_format($order->total, 0, ',', '.') }}</span>
                </div>
                <div class="th-row"><span>Dibayar</span><span>Rp {{ number_format($order->paid_amount, 0, ',', '.') }}</span></div>
                <div class="th-row fw-bold"><span>Sisa</span><span>Rp {{ number_format($order->remaining_amount, 0, ',', '.') }}</span></div>

                @if($order->notes)
                    <div class="th-dash"></div>
                    <div style="font-size: 10.5px;"><strong>Catatan:</strong> {{ $order->notes }}</div>
                @endif

                <div class="th-dash"></div>

                <div class="th-center fw-bold my-1">
                    ** STATUS: {{ $payStampText }} **
                </div>
                <div class="th-center" style="font-size: 10.5px;">
                    Terima kasih telah berbelanja!<br>
                    Simpan struk ini sebagai bukti sah.
                </div>
            </div>
        </div>

    </div>

    <script>
        function setReceiptMode(mode) {
            const isThermal = mode === 'thermal';
            document.body.classList.toggle('thermal-mode', isThermal);

            document.getElementById('btnModeInvoice').classList.toggle('active', !isThermal);
            document.getElementById('btnModeThermal').classList.toggle('active', isThermal);

            const printLabel = document.getElementById('printBtnLabel');
            if (printLabel) {
                printLabel.textContent = isThermal ? 'Cetak Struk Thermal' : 'Cetak Nota';
            }

            const pageStyle = document.getElementById('dynamicPagePrintStyle');
            if (pageStyle) {
                pageStyle.textContent = isThermal
                    ? '@page { size: 80mm auto; margin: 4mm; }'
                    : '@page { size: auto; margin: 10mm; }';
            }

            try {
                localStorage.setItem('oscar_receipt_mode', mode);
            } catch (_) {}
        }

        (function initReceiptMode() {
            try {
                const saved = localStorage.getItem('oscar_receipt_mode');
                if (saved === 'thermal') {
                    setReceiptMode('thermal');
                }
            } catch (_) {}
        })();
    </script>
</body>
</html>
