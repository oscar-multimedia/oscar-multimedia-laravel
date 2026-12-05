@extends('layouts.app')

@section('title', 'Dashboard Operasional')

@section('content')
    @php
        $defaultPeriod = '7d';
        $activePeriodData = $periodAnalytics[$defaultPeriod];
    @endphp

    <x-admin.page-header
        title="Ringkasan Operasional"
        subtitle="Pantau omzet masuk, antrian pesanan, piutang DP, dan stok barang secara real-time"
        wrapAt="xl">
        <x-slot:actions>
            <div class="admin-period-switch" role="group" aria-label="Pilih periode analitik" id="dashPeriodSwitch">
                <button type="button" class="admin-period-btn active" data-period="7d">7 Hari</button>
                <button type="button" class="admin-period-btn" data-period="30d">30 Hari</button>
                <button type="button" class="admin-period-btn" data-period="month">Bulan Ini</button>
            </div>
            <div class="d-flex align-items-center gap-2 text-nowrap">
                <a href="{{ route('admin.orders.export') }}" class="btn-admin-secondary">
                    <i class="bi bi-file-earmark-excel"></i>
                    <span>Export Excel</span>
                </a>
                <a href="{{ route('admin.orders.create') }}" class="btn-admin-primary">
                    <i class="bi bi-plus-lg"></i>
                    <span>Input Pesanan</span>
                </a>
            </div>
        </x-slot:actions>
    </x-admin.page-header>

    {{-- Row 1: 4 Bento KPI Cards --}}
    <div class="admin-dash-kpi-grid">
        <div class="admin-dash-kpi">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="small fw-semibold" style="color: var(--admin-muted);">
                    Omzet Terbayar (<span id="kpiPeriodLabel">{{ $activePeriodData['label'] }}</span>)
                </span>
                <span class="admin-dash-kpi-icon" style="background-color: var(--admin-success-bg); color: var(--admin-success-text);">
                    <i class="bi bi-cash-stack"></i>
                </span>
            </div>
            <div class="admin-dash-kpi-value tabular-nums" id="kpiRevenueValue">{{ $activePeriodData['revenue_formatted'] }}</div>
            <div class="d-flex align-items-center justify-content-between gap-2 mt-2" style="font-size: 0.74rem; color: var(--admin-muted);">
                <span id="kpiDeltaBadge">
                    @if($activePeriodData['delta_percent'] === null)
                        <x-admin.badge tone="neutral">Belum ada pembanding</x-admin.badge>
                    @elseif($activePeriodData['delta_percent'] >= 0)
                        <x-admin.badge tone="success">+{{ number_format($activePeriodData['delta_percent'], 1, ',', '.') }}%</x-admin.badge>
                    @else
                        <x-admin.badge tone="danger">{{ number_format($activePeriodData['delta_percent'], 1, ',', '.') }}%</x-admin.badge>
                    @endif
                </span>
                <span id="kpiCompareLabel">{{ $activePeriodData['compare_label'] }}</span>
            </div>
        </div>

        <a href="{{ route('admin.orders.index') }}" class="admin-dash-kpi">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="small fw-semibold" style="color: var(--admin-muted);">Pesanan Aktif</span>
                <span class="admin-dash-kpi-icon" style="background-color: var(--admin-gold-soft); color: var(--admin-gold-text);">
                    <i class="bi bi-receipt"></i>
                </span>
            </div>
            <div class="admin-dash-kpi-value tabular-nums">{{ $activeOrdersCount }} order</div>
            <div class="mt-2" style="font-size: 0.74rem; color: var(--admin-muted);">
                {{ $activeBreakdown['new'] }} Baru &middot; {{ $activeBreakdown['in_progress'] }} Diproses &middot; {{ $activeBreakdown['ready'] }} Siap
            </div>
        </a>

        <a href="{{ route('admin.orders.index', ['payment_status' => 'partial']) }}" class="admin-dash-kpi">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="small fw-semibold" style="color: var(--admin-muted);">Sisa Tagihan (DP / Belum Bayar)</span>
                <span class="admin-dash-kpi-icon" style="background-color: var(--admin-gold-soft); color: var(--admin-gold-text);">
                    <i class="bi bi-hourglass-split"></i>
                </span>
            </div>
            <div class="admin-dash-kpi-value tabular-nums">Rp {{ number_format($totalReceivables, 0, ',', '.') }}</div>
            <div class="mt-2">
                <x-admin.badge :tone="$unpaidOrdersCount > 0 ? 'warning' : 'success'">
                    {{ $unpaidOrdersCount > 0 ? $unpaidOrdersCount . ' order menunggu pelunasan' : 'Seluruh pesanan lunas' }}
                </x-admin.badge>
            </div>
        </a>

        <a href="{{ route('admin.stock-movements.index') }}" class="admin-dash-kpi">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="small fw-semibold" style="color: var(--admin-muted);">Stok di Bawah Minimum</span>
                <span class="admin-dash-kpi-icon" style="background-color: {{ $lowStockProducts->isNotEmpty() ? 'var(--admin-danger-bg)' : 'var(--admin-success-bg)' }}; color: {{ $lowStockProducts->isNotEmpty() ? 'var(--admin-danger-text)' : 'var(--admin-success-text)' }};">
                    <i class="bi bi-box-seam"></i>
                </span>
            </div>
            <div class="admin-dash-kpi-value tabular-nums" style="color: {{ $lowStockProducts->isNotEmpty() ? 'var(--admin-danger-text)' : 'var(--admin-text)' }};">
                {{ $lowStockProducts->count() }} item
            </div>
            <div class="d-flex align-items-center justify-content-between gap-2 mt-2" style="font-size: 0.74rem; color: var(--admin-muted);">
                <x-admin.badge :tone="$lowStockProducts->isNotEmpty() ? 'danger' : 'success'">
                    {{ $lowStockProducts->isNotEmpty() ? 'Perlu restock segera' : 'Seluruh stok aman' }}
                </x-admin.badge>
                <span>Kartu Stok →</span>
            </div>
        </a>
    </div>

    {{-- Row 2: Interactive SVG Charts (Omzet Trend + Payment Method Donut) --}}
    <div class="row g-4 mb-4 align-items-stretch">
        <div class="col-xl-8">
            <x-admin.card title="Tren Omzet Pembayaran" subtitle="Arahkan kursor atau ketuk titik/batang grafik untuk melihat nominal & jumlah transaksi" class="h-100">
                <x-slot:headerActions>
                    <div class="admin-inner-tabs" id="dashChartTypeSwitch">
                        <button type="button" class="admin-inner-tab active" data-chart-type="line">Area</button>
                        <button type="button" class="admin-inner-tab" data-chart-type="bar">Batang</button>
                    </div>
                </x-slot:headerActions>

                <div class="admin-svg-chart-wrap" style="height: 235px;" id="dashRevenueChart"></div>
            </x-admin.card>
        </div>

        <div class="col-xl-4">
            <x-admin.card title="Metode Pembayaran" class="h-100">
                <x-slot:headerActions>
                    <x-admin.badge tone="neutral" id="dashPayPeriodBadge">{{ $activePeriodData['label'] }}</x-admin.badge>
                </x-slot:headerActions>

                <div class="d-flex flex-column gap-3">
                    <div class="admin-svg-chart-wrap d-flex align-items-center justify-content-center" style="height: 156px;" id="dashPayDonut"></div>

                    <div class="d-flex flex-column gap-2" style="font-size: 0.8rem;">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="d-inline-flex align-items-center gap-2">
                                <span style="width: 9px; height: 9px; border-radius: 3px; background-color: #D9A426;"></span>
                                <span>QRIS</span>
                            </span>
                            <strong class="tabular-nums" id="payShareQris">
                                Rp {{ number_format($activePeriodData['methods']['qris']['amount'], 0, ',', '.') }} ({{ $activePeriodData['methods']['qris']['percent'] }}%)
                            </strong>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="d-inline-flex align-items-center gap-2">
                                <span style="width: 9px; height: 9px; border-radius: 3px; background-color: #1B7A46;"></span>
                                <span>Transfer Bank</span>
                            </span>
                            <strong class="tabular-nums" id="payShareTransfer">
                                Rp {{ number_format($activePeriodData['methods']['transfer']['amount'], 0, ',', '.') }} ({{ $activePeriodData['methods']['transfer']['percent'] }}%)
                            </strong>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="d-inline-flex align-items-center gap-2">
                                <span style="width: 9px; height: 9px; border-radius: 3px; background-color: #6E665B;"></span>
                                <span>Cash</span>
                            </span>
                            <strong class="tabular-nums" id="payShareCash">
                                Rp {{ number_format($activePeriodData['methods']['cash']['amount'], 0, ',', '.') }} ({{ $activePeriodData['methods']['cash']['percent'] }}%)
                            </strong>
                        </div>
                    </div>
                </div>
            </x-admin.card>
        </div>
    </div>

    {{-- Row 3: Tabbed Orders Table + Low Stock & Top 3 Items --}}
    <div class="row g-4 align-items-start">
        <div class="col-xl-8">
            <x-admin.card :noPadding="true">
                <div class="admin-card-header">
                    <div class="admin-inner-tabs" id="dashOrdersTabSwitch">
                        <button type="button" class="admin-inner-tab active" data-orders-tab="recent">Pesanan Terbaru</button>
                        <button type="button" class="admin-inner-tab" data-orders-tab="unpaid">
                            Menunggu Pelunasan ({{ $unpaidOrdersCount }})
                        </button>
                    </div>
                    <a href="{{ route('admin.orders.index') }}" class="text-decoration-none small fw-medium" style="color: var(--admin-muted);">
                        Lihat semua →
                    </a>
                </div>

                <div id="dashTabRecent" class="table-responsive">
                    <table class="table admin-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>No. Order</th>
                                <th>Pelanggan</th>
                                <th>Tahap</th>
                                <th class="text-end">Total</th>
                                <th class="text-end">Pembayaran</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentOrders as $order)
                                @php
                                    $statusTone = match($order->status) {
                                        'completed' => 'success',
                                        'cancelled' => 'danger',
                                        'in_progress', 'ready' => 'warning',
                                        default => 'neutral',
                                    };
                                    $statusLabel = match($order->status) {
                                        'new' => 'Baru',
                                        'in_progress' => 'Diproses',
                                        'ready' => $order->isPickup() ? 'Siap Diambil' : 'Siap Diantar',
                                        'completed' => 'Selesai',
                                        'cancelled' => 'Dibatalkan',
                                        default => strtoupper($order->status),
                                    };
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
                                    <td class="font-monospace fw-medium text-nowrap">
                                        <a href="{{ route('admin.orders.show', $order) }}" class="text-decoration-none" style="color: var(--admin-text);">
                                            {{ $order->order_number }}
                                        </a>
                                    </td>
                                    <td>
                                        <div class="fw-medium">{{ $order->customer_name }}</div>
                                        <div style="font-size: 0.72rem; color: var(--admin-muted);">
                                            {{ $order->channel === 'whatsapp' ? 'WhatsApp' : 'Walk-in' }} &middot; {{ $order->isPickup() ? 'Di Toko' : 'Diantar' }}
                                        </div>
                                    </td>
                                    <td class="text-nowrap"><x-admin.badge :tone="$statusTone">{{ $statusLabel }}</x-admin.badge></td>
                                    <td class="text-end tabular-nums fw-medium text-nowrap">Rp {{ number_format($order->total, 0, ',', '.') }}</td>
                                    <td class="text-end text-nowrap"><x-admin.badge :tone="$payTone">{{ $payLabel }}</x-admin.badge></td>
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

                <div id="dashTabUnpaid" class="table-responsive d-none">
                    <table class="table admin-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>No. Order</th>
                                <th>Pelanggan</th>
                                <th class="text-end">Total</th>
                                <th class="text-end">Sisa Tagihan</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($topUnpaidOrders as $order)
                                <tr>
                                    <td class="font-monospace fw-medium text-nowrap">
                                        <a href="{{ route('admin.orders.show', $order) }}" class="text-decoration-none" style="color: var(--admin-text);">
                                            {{ $order->order_number }}
                                        </a>
                                    </td>
                                    <td>{{ $order->customer_name }}</td>
                                    <td class="text-end tabular-nums text-nowrap">Rp {{ number_format($order->total, 0, ',', '.') }}</td>
                                    <td class="text-end tabular-nums fw-semibold text-nowrap" style="color: var(--admin-danger-text);">
                                        Rp {{ number_format($order->remaining_amount, 0, ',', '.') }}
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <a href="{{ route('admin.orders.show', $order) }}" class="btn-admin-secondary btn-admin-sm">
                                            <i class="bi bi-wallet2"></i>
                                            <span>Pelunasan</span>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <x-admin.empty-state
                                    icon="bi-check2-circle"
                                    title="Tidak ada tagihan tertunda"
                                    description="Seluruh pesanan aktif sudah berstatus lunas."
                                    colspan="5" />
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-admin.card>
        </div>

        <div class="col-xl-4">
            <x-admin.card title="Peringatan Stok Menipis">
                <x-slot:headerActions>
                    <a href="{{ route('admin.stock-movements.index') }}" class="text-decoration-none small fw-semibold" style="color: var(--admin-gold-text);">
                        Restock →
                    </a>
                </x-slot:headerActions>

                @if($lowStockProducts->isEmpty())
                    <div class="text-center py-2">
                        <div class="mb-1" style="color: var(--admin-success-text); font-size: 1.35rem;"><i class="bi bi-check2-circle"></i></div>
                        <div class="fw-semibold small">Stok aman</div>
                        <div style="font-size: 0.75rem; color: var(--admin-muted);">Seluruh barang fisik berada di atas batas minimum.</div>
                    </div>
                @else
                    <div class="d-flex flex-column gap-3">
                        @foreach($lowStockProducts as $item)
                            @php
                                $ratio = $item->min_stock > 0
                                    ? min(100, max(8, (int) round(($item->stock / $item->min_stock) * 100)))
                                    : 10;
                            @endphp
                            <div>
                                <div class="d-flex justify-content-between align-items-baseline gap-2" style="font-size: 0.81rem;">
                                    <span class="fw-semibold text-truncate" title="{{ $item->nama_produk }}">{{ $item->nama_produk }}</span>
                                    <span class="tabular-nums fw-bold flex-shrink-0" style="color: var(--admin-danger-text);">
                                        {{ $item->stock }} / min {{ $item->min_stock }}
                                    </span>
                                </div>
                                <div class="admin-stock-track">
                                    <div class="admin-stock-fill" style="width: {{ $ratio }}%;"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                <div class="border-top mt-3 pt-3" style="border-color: var(--admin-divider) !important;">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fw-bold text-uppercase" style="font-size: 0.71rem; letter-spacing: 0.04em; color: var(--admin-muted);">
                            Top Produk &amp; Jasa (<span id="topItemsPeriodLabel">{{ $activePeriodData['label'] }}</span>)
                        </span>
                    </div>
                    <div id="dashTopItemsList" class="d-flex flex-column gap-2" style="font-size: 0.8rem;">
                        @forelse($activePeriodData['top_items'] as $idx => $top)
                            <div class="d-flex justify-content-between align-items-center gap-2">
                                <span class="text-truncate">{{ $idx + 1 }}. {{ $top['name'] }}</span>
                                <strong class="tabular-nums flex-shrink-0">{{ $top['qty'] }}x</strong>
                            </div>
                        @empty
                            <div style="font-size: 0.76rem; color: var(--admin-muted);">Belum ada item terjual pada periode ini.</div>
                        @endforelse
                    </div>
                </div>
            </x-admin.card>
        </div>
    </div>

    <script type="application/json" id="dashAnalyticsPayload">@json($periodAnalytics)</script>
@endsection

@push('scripts')
<script>
    (function () {
        const payloadEl = document.getElementById('dashAnalyticsPayload');
        if (!payloadEl) return;

        let analytics = {};
        try {
            analytics = JSON.parse(payloadEl.textContent || '{}');
        } catch (_) {
            return;
        }

        let currentPeriod = '7d';
        let currentChartType = 'line';

        const formatRp = (v) => 'Rp ' + Number(v || 0).toLocaleString('id-ID');
        const formatShortRp = (v) => {
            if (v >= 1000000) return 'Rp ' + (v / 1000000).toFixed(1).replace('.0', '') + 'jt';
            if (v >= 1000) return 'Rp ' + Math.round(v / 1000) + 'rb';
            return 'Rp ' + Math.round(v);
        };

        function escapeHtml(str) {
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        }

        function attachTooltip(container, triggers) {
            let tip = container.querySelector('.admin-svg-tooltip');
            if (!tip) {
                tip = document.createElement('div');
                tip.className = 'admin-svg-tooltip';
                container.appendChild(tip);
            }

            triggers.forEach((el) => {
                const showTip = () => {
                    tip.innerHTML = el.dataset.tip || '';
                    const cRect = container.getBoundingClientRect();
                    const eRect = el.getBoundingClientRect();
                    tip.style.left = (eRect.left - cRect.left + eRect.width / 2) + 'px';
                    tip.style.top = (eRect.top - cRect.top) + 'px';
                    tip.classList.add('show');
                };

                el.addEventListener('mouseenter', showTip);
                el.addEventListener('click', (e) => {
                    e.stopPropagation();
                    showTip();
                });
                el.addEventListener('mouseleave', () => tip.classList.remove('show'));
            });

            if (!container.dataset.tipDismissBound) {
                container.dataset.tipDismissBound = '1';
                document.addEventListener('click', () => {
                    const currentTip = container.querySelector('.admin-svg-tooltip');
                    if (currentTip) currentTip.classList.remove('show');
                });
            }
        }

        function renderRevenueChart(containerId, labels, values, counts, type) {
            const container = document.getElementById(containerId);
            if (!container) return;

            if (!labels || labels.length === 0) {
                container.innerHTML = '<div class="h-100 d-flex align-items-center justify-content-center small text-muted">Belum ada data pada periode ini.</div>';
                return;
            }

            const W = 640, H = 220;
            const padL = 62, padR = 18, padT = 16, padB = 30;
            const plotW = W - padL - padR;
            const plotH = H - padT - padB;
            const maxVal = Math.max(...values, 100000) * 1.15;

            let gridSvg = '';
            const steps = 4;
            for (let i = 0; i <= steps; i++) {
                const y = padT + (plotH * i) / steps;
                const val = maxVal * (1 - i / steps);
                gridSvg += `<line x1="${padL}" y1="${y}" x2="${W - padR}" y2="${y}" stroke="#EFE9DF" stroke-width="1"/>`;
                gridSvg += `<text x="${padL - 8}" y="${y + 4}" text-anchor="end" font-size="11" fill="#766E62">${formatShortRp(val)}</text>`;
            }

            let xLabelsSvg = '';
            let bodySvg = '';
            const n = labels.length;

            if (type === 'bar') {
                const slotW = plotW / n;
                const barW = Math.min(44, slotW * 0.56);
                values.forEach((v, i) => {
                    const cx = padL + slotW * i + slotW / 2;
                    const bh = Math.max(4, (v / maxVal) * plotH);
                    const y = padT + plotH - bh;
                    const cnt = counts[i] || 0;
                    const tipHtml = `${escapeHtml(labels[i])} (${cnt}x bayar)<br><span style="color:#F4C95D">${formatRp(v)}</span>`;
                    bodySvg += `<rect class="admin-svg-bar" x="${cx - barW / 2}" y="${y}" width="${barW}" height="${bh}" rx="6" fill="#D9A426" data-tip="${escapeHtml(tipHtml)}"/>`;
                    xLabelsSvg += `<text x="${cx}" y="${H - 8}" text-anchor="middle" font-size="10.5" fill="#766E62">${escapeHtml(labels[i])}</text>`;
                });
            } else {
                const pts = values.map((v, i) => {
                    const x = n === 1 ? padL + plotW / 2 : padL + (plotW * i) / (n - 1);
                    const y = padT + plotH - (v / maxVal) * plotH;
                    return { x, y, v, label: labels[i], cnt: counts[i] || 0 };
                });

                let lineD = `M ${pts[0].x} ${pts[0].y}`;
                for (let i = 1; i < pts.length; i++) {
                    const prev = pts[i - 1], curr = pts[i];
                    const midX = (prev.x + curr.x) / 2;
                    lineD += ` C ${midX} ${prev.y}, ${midX} ${curr.y}, ${curr.x} ${curr.y}`;
                }
                const areaD = `${lineD} L ${pts[pts.length - 1].x} ${padT + plotH} L ${pts[0].x} ${padT + plotH} Z`;
                const gradId = 'dashRevGrad';

                bodySvg += `
                    <defs>
                        <linearGradient id="${gradId}" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="#D9A426" stop-opacity="0.28"/>
                            <stop offset="100%" stop-color="#D9A426" stop-opacity="0.02"/>
                        </linearGradient>
                    </defs>
                    <path d="${areaD}" fill="url(#${gradId})"/>
                    <path d="${lineD}" fill="none" stroke="#C4921E" stroke-width="2.6" stroke-linecap="round"/>
                `;

                pts.forEach((p) => {
                    const tipHtml = `${escapeHtml(p.label)} (${p.cnt}x bayar)<br><span style="color:#F4C95D">${formatRp(p.v)}</span>`;
                    bodySvg += `<circle class="admin-svg-hit" cx="${p.x}" cy="${p.y}" r="5.5" fill="#D9A426" stroke="#FFFFFF" stroke-width="2.2" data-tip="${escapeHtml(tipHtml)}"/>`;
                    xLabelsSvg += `<text x="${p.x}" y="${H - 8}" text-anchor="middle" font-size="10.5" fill="#766E62">${escapeHtml(p.label)}</text>`;
                });
            }

            container.innerHTML = `<svg viewBox="0 0 ${W} ${H}" preserveAspectRatio="none">${gridSvg}${bodySvg}${xLabelsSvg}</svg>`;
            attachTooltip(container, container.querySelectorAll('[data-tip]'));
        }

        function renderPayDonut(containerId, methods) {
            const container = document.getElementById(containerId);
            if (!container) return;

            const items = [
                { label: 'QRIS', color: '#D9A426', amount: methods?.qris?.amount || 0, percent: methods?.qris?.percent || 0 },
                { label: 'Transfer Bank', color: '#1B7A46', amount: methods?.transfer?.amount || 0, percent: methods?.transfer?.percent || 0 },
                { label: 'Cash', color: '#6E665B', amount: methods?.cash?.amount || 0, percent: methods?.cash?.percent || 0 },
            ];
            const total = items.reduce((s, it) => s + it.amount, 0);
            const r = 56;
            const circ = 2 * Math.PI * r;
            let offset = 0;
            let segs = '';

            if (total > 0) {
                items.forEach((it) => {
                    if (it.amount <= 0) return;
                    const dash = (it.amount / total) * circ;
                    const tipHtml = `${it.label}: ${it.percent}%<br><span style="color:#F4C95D">${formatRp(it.amount)}</span>`;
                    segs += `<circle class="admin-svg-donut-seg" cx="76" cy="76" r="${r}" fill="none" stroke="${it.color}" stroke-width="22" stroke-dasharray="${dash} ${circ - dash}" stroke-dashoffset="${-offset}" transform="rotate(-90 76 76)" data-tip="${escapeHtml(tipHtml)}"/>`;
                    offset += dash;
                });
            }

            container.innerHTML = `
                <svg viewBox="0 0 152 152" style="width: 152px; height: 152px;">
                    <circle cx="76" cy="76" r="${r}" fill="none" stroke="#F0EAE0" stroke-width="22"/>
                    ${segs}
                    <text x="76" y="71" text-anchor="middle" font-size="10" font-weight="600" fill="#766E62">TOTAL</text>
                    <text x="76" y="88" text-anchor="middle" font-size="12.5" font-weight="700" fill="#1E1B16">${formatShortRp(total)}</text>
                </svg>
            `;
            attachTooltip(container, container.querySelectorAll('[data-tip]'));
        }

        function renderPeriod(period) {
            const d = analytics[period];
            if (!d) return;
            currentPeriod = period;

            document.getElementById('kpiPeriodLabel').textContent = d.label;
            document.getElementById('kpiRevenueValue').textContent = d.revenue_formatted;
            document.getElementById('kpiCompareLabel').textContent = d.compare_label;
            document.getElementById('dashPayPeriodBadge').textContent = d.label;
            document.getElementById('topItemsPeriodLabel').textContent = d.label;

            const deltaBadge = document.getElementById('kpiDeltaBadge');
            if (d.delta_percent === null || d.delta_percent === undefined) {
                deltaBadge.innerHTML = '<span class="admin-badge admin-badge-neutral">Belum ada pembanding</span>';
            } else if (d.delta_percent >= 0) {
                deltaBadge.innerHTML = `<span class="admin-badge admin-badge-success">+${Number(d.delta_percent).toFixed(1).replace('.', ',')}%</span>`;
            } else {
                deltaBadge.innerHTML = `<span class="admin-badge admin-badge-danger">${Number(d.delta_percent).toFixed(1).replace('.', ',')}%</span>`;
            }

            document.getElementById('payShareQris').textContent = `${formatRp(d.methods.qris.amount)} (${d.methods.qris.percent}%)`;
            document.getElementById('payShareTransfer').textContent = `${formatRp(d.methods.transfer.amount)} (${d.methods.transfer.percent}%)`;
            document.getElementById('payShareCash').textContent = `${formatRp(d.methods.cash.amount)} (${d.methods.cash.percent}%)`;

            const topList = document.getElementById('dashTopItemsList');
            if (topList) {
                if (!d.top_items || d.top_items.length === 0) {
                    topList.innerHTML = '<div style="font-size: 0.76rem; color: var(--admin-muted);">Belum ada item terjual pada periode ini.</div>';
                } else {
                    topList.innerHTML = d.top_items.map((item, idx) => `
                        <div class="d-flex justify-content-between align-items-center gap-2">
                            <span class="text-truncate">${idx + 1}. ${escapeHtml(item.name)}</span>
                            <strong class="tabular-nums flex-shrink-0">${item.qty}x</strong>
                        </div>
                    `).join('');
                }
            }

            renderRevenueChart('dashRevenueChart', d.labels, d.values, d.counts, currentChartType);
            renderPayDonut('dashPayDonut', d.methods);
        }

        document.getElementById('dashPeriodSwitch')?.addEventListener('click', function (e) {
            const btn = e.target.closest('[data-period]');
            if (!btn) return;
            this.querySelectorAll('.admin-period-btn').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            renderPeriod(btn.getAttribute('data-period'));
        });

        document.getElementById('dashChartTypeSwitch')?.addEventListener('click', function (e) {
            const btn = e.target.closest('[data-chart-type]');
            if (!btn) return;
            this.querySelectorAll('.admin-inner-tab').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            currentChartType = btn.getAttribute('data-chart-type');
            const d = analytics[currentPeriod];
            if (d) {
                renderRevenueChart('dashRevenueChart', d.labels, d.values, d.counts, currentChartType);
            }
        });

        document.getElementById('dashOrdersTabSwitch')?.addEventListener('click', function (e) {
            const btn = e.target.closest('[data-orders-tab]');
            if (!btn) return;
            this.querySelectorAll('.admin-inner-tab').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            const tab = btn.getAttribute('data-orders-tab');
            document.getElementById('dashTabRecent')?.classList.toggle('d-none', tab !== 'recent');
            document.getElementById('dashTabUnpaid')?.classList.toggle('d-none', tab !== 'unpaid');
        });

        renderPeriod(currentPeriod);
    })();
</script>
@endpush
