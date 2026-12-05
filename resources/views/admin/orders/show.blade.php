@extends('layouts.app')

@section('title', 'Detail Pesanan ' . $order->order_number)

@section('content')
    <x-admin.page-header
        :title="$order->order_number"
        :subtitle="'Dibuat ' . $order->created_at->format('d M Y H:i') . ' oleh ' . ($order->creator?->name ?? 'Admin')"
        :backUrl="route('admin.orders.index')">
        <x-slot:actions>
            @if($waSummary = $order->whatsappSummaryUrl())
                <a href="{{ $waSummary }}" target="_blank" rel="noopener" class="btn-admin-secondary">
                    <i class="bi bi-whatsapp" style="color: var(--admin-success-text);"></i>
                    <span>Kirim Nota WA</span>
                </a>
            @endif
            @if($order->status === 'ready' && ($waReady = $order->whatsappReadyUrl()))
                <a href="{{ $waReady }}" target="_blank" rel="noopener" class="btn-admin-secondary">
                    <i class="bi bi-whatsapp" style="color: var(--admin-success-text);"></i>
                    <span>Kabari Siap</span>
                </a>
            @endif
            <a href="{{ route('admin.orders.receipt', $order) }}" target="_blank" class="btn-admin-primary">
                <i class="bi bi-printer"></i>
                <span>Cetak Nota</span>
            </a>
        </x-slot:actions>
    </x-admin.page-header>

    @if($errors->any())
        <div class="alert alert-danger py-2 small mb-3">{{ $errors->first() }}</div>
    @endif

    {{-- Status Stepper Strip --}}
    @if($order->status !== 'cancelled')
        @php
            $steps = ['new' => 'Baru', 'in_progress' => 'Diproses', 'ready' => 'Siap Diambil/Kirim', 'completed' => 'Selesai'];
            $keys = array_keys($steps);
            $currentIndex = array_search($order->status, $keys, true);
        @endphp
        <div class="admin-card p-3 mb-4">
            <div class="row g-2 text-center">
                @foreach($steps as $sKey => $sLabel)
                    @php
                        $idx = array_search($sKey, $keys, true);
                        $isDone = $currentIndex !== false && $idx <= $currentIndex;
                    @endphp
                    <div class="col-6 col-md-3">
                        <div class="py-2 px-2 rounded border small {{ $isDone ? 'fw-semibold' : '' }}"
                             style="background-color: {{ $isDone ? 'var(--admin-gold-soft)' : 'var(--admin-bg)' }}; border-color: {{ $isDone ? 'var(--admin-gold-accent)' : 'var(--admin-border)' }} !important; color: {{ $isDone ? 'var(--admin-gold-text)' : 'var(--admin-muted)' }};">
                            {{ $loop->iteration }}. {{ $sLabel }}
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <div class="row g-4 align-items-start">
        <div class="col-lg-8 d-flex flex-column gap-4">
            <x-admin.card title="Rincian Item Pesanan" :noPadding="true">
                <div class="table-responsive">
                    <table class="table admin-table align-middle">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th class="text-end">Harga</th>
                                <th class="text-center">Qty</th>
                                <th class="text-end">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($order->items as $item)
                                <tr>
                                    <td>
                                        <div class="fw-medium">
                                            {{ $item->product_name }}
                                            <x-admin.badge :tone="$item->item_type === 'service' ? 'neutral' : 'warning'" class="ms-1">
                                                {{ $item->item_type === 'service' ? 'Jasa' : 'Barang' }}
                                            </x-admin.badge>
                                        </div>
                                        @if($item->notes)
                                            <div style="font-size: 0.74rem; color: var(--admin-muted);">{{ $item->notes }}</div>
                                        @endif
                                    </td>
                                    <td class="text-end tabular-nums">Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                                    <td class="text-center tabular-nums">{{ $item->quantity }}</td>
                                    <td class="text-end tabular-nums fw-semibold">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="p-3 border-top" style="border-color: var(--admin-border) !important; background-color: var(--admin-bg);">
                    <div class="d-flex justify-content-between small mb-1">
                        <span style="color: var(--admin-muted);">Subtotal</span>
                        <span class="tabular-nums">Rp {{ number_format($order->subtotal, 0, ',', '.') }}</span>
                    </div>
                    @if($order->discount > 0)
                        <div class="d-flex justify-content-between small mb-1" style="color: var(--admin-success-text);">
                            <span>Diskon</span>
                            <span class="tabular-nums">- Rp {{ number_format($order->discount, 0, ',', '.') }}</span>
                        </div>
                    @endif
                    <div class="d-flex justify-content-between small mb-2">
                        <span style="color: var(--admin-muted);">Ongkos Kirim</span>
                        <span class="tabular-nums">Rp {{ number_format($order->shipping_cost, 0, ',', '.') }}</span>
                    </div>
                    <div class="d-flex justify-content-between fw-semibold pt-2 border-top" style="border-color: var(--admin-border) !important; font-size: 1rem;">
                        <span>Total Tagihan</span>
                        <span class="tabular-nums">Rp {{ number_format($order->total, 0, ',', '.') }}</span>
                    </div>
                </div>
            </x-admin.card>

            <x-admin.card title="Riwayat Pembayaran (DP & Pelunasan)" :noPadding="true">
                <div class="table-responsive">
                    <table class="table admin-table align-middle">
                        <thead>
                            <tr>
                                <th>Waktu</th>
                                <th>Jenis</th>
                                <th>Metode</th>
                                <th>Penerima</th>
                                <th class="text-end">Nominal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($order->payments as $payment)
                                <tr>
                                    <td style="color: var(--admin-muted);">{{ $payment->paid_at->format('d M Y H:i') }}</td>
                                    <td><x-admin.badge tone="neutral">{{ $payment->type }}</x-admin.badge></td>
                                    <td>{{ strtoupper($payment->method) }}</td>
                                    <td>{{ $payment->receiver?->name ?? '-' }}</td>
                                    <td class="text-end tabular-nums fw-semibold">Rp {{ number_format($payment->amount, 0, ',', '.') }}</td>
                                </tr>
                            @empty
                                <x-admin.empty-state
                                    icon="bi-wallet2"
                                    title="Belum ada pembayaran"
                                    description="Catat pembayaran DP atau pelunasan di panel kanan."
                                    colspan="5" />
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-admin.card>
        </div>

        <div class="col-lg-4 d-flex flex-column gap-4">
            <x-admin.card title="Informasi Pelanggan">
                <div class="d-flex flex-column gap-2 small">
                    <div><span style="color: var(--admin-muted);">Pelanggan:</span> <strong>{{ $order->customer_name }}</strong> ({{ $order->customer_phone ?: '-' }})</div>
                    <div><span style="color: var(--admin-muted);">Sumber:</span> {{ $order->channel === 'whatsapp' ? 'WhatsApp' : 'Walk-in' }}</div>
                    <div><span style="color: var(--admin-muted);">Pengambilan:</span> {{ $order->isPickup() ? 'Pick Up di Toko' : 'Diantar' }}</div>
                    @if($order->isDelivery() && $order->shipping_address)
                        <div><span style="color: var(--admin-muted);">Alamat:</span> {{ $order->shipping_address }}</div>
                    @endif
                    @if($order->notes)
                        <div><span style="color: var(--admin-muted);">Catatan:</span> {{ $order->notes }}</div>
                    @endif
                    <div class="pt-2 d-flex gap-2">
                        @php
                            $payTone = $order->payment_status === 'paid' ? 'success' : ($order->payment_status === 'partial' ? 'warning' : 'danger');
                        @endphp
                        <x-admin.badge :tone="$order->status === 'cancelled' ? 'danger' : ($order->status === 'completed' ? 'success' : 'neutral')">
                            Status: {{ strtoupper($order->status) }}
                        </x-admin.badge>
                        <x-admin.badge :tone="$payTone">
                            Bayar: {{ strtoupper($order->payment_status) }}
                        </x-admin.badge>
                    </div>
                </div>
            </x-admin.card>

            @if($order->status !== 'cancelled' && $order->remaining_amount > 0)
                <x-admin.card title="Catat Pelunasan / DP">
                    <div class="small mb-3" style="color: var(--admin-danger-text);">
                        Sisa Tagihan: <strong class="tabular-nums">Rp {{ number_format($order->remaining_amount, 0, ',', '.') }}</strong>
                    </div>
                    <form action="{{ route('admin.orders.payments.store', $order) }}" method="POST" class="d-flex flex-column gap-2">
                        @csrf
                        <div>
                            <label class="form-label small fw-medium mb-1">Nominal (Rp)</label>
                            <input type="number" name="amount" class="admin-input tabular-nums w-100 @error('amount') is-invalid @enderror" min="1" max="{{ $order->remaining_amount }}" value="{{ old('amount', $order->remaining_amount) }}" required>
                            @error('amount')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div>
                            <label class="form-label small fw-medium mb-1">Metode</label>
                            <select name="method" class="admin-input form-select w-100" required>
                                <option value="cash">Cash</option>
                                <option value="transfer">Transfer Bank</option>
                                <option value="qris">QRIS</option>
                            </select>
                        </div>
                        <div>
                            <label class="form-label small fw-medium mb-1">Catatan (Opsional)</label>
                            <input type="text" name="notes" class="admin-input w-100" placeholder="Contoh: Pelunasan cash">
                        </div>
                        <button type="submit" class="btn-admin-primary w-100 mt-1">
                            <i class="bi bi-check2"></i>
                            <span>Simpan Pembayaran</span>
                        </button>
                    </form>
                </x-admin.card>
            @endif

            @if(in_array($order->status, ['new', 'in_progress', 'ready']))
                <x-admin.card title="Proses Pesanan">
                    <div class="d-flex flex-column gap-2">
                        @if($order->status === 'new')
                            <form action="{{ route('admin.orders.status', $order) }}" method="POST">
                                @csrf @method('PATCH')
                                <input type="hidden" name="status" value="in_progress">
                                <button type="submit" class="btn-admin-secondary w-100">
                                    <i class="bi bi-play-circle"></i>
                                    <span>Mulai Kerjakan</span>
                                </button>
                            </form>
                        @endif

                        @if(in_array($order->status, ['new', 'in_progress']))
                            <form action="{{ route('admin.orders.status', $order) }}" method="POST">
                                @csrf @method('PATCH')
                                <input type="hidden" name="status" value="ready">
                                <button type="submit" class="btn-admin-secondary w-100">
                                    <i class="bi bi-box-seam"></i>
                                    <span>Tandai Siap Diambil/Kirim</span>
                                </button>
                            </form>
                        @endif

                        @if($order->status === 'ready')
                            <form action="{{ route('admin.orders.status', $order) }}" method="POST">
                                @csrf @method('PATCH')
                                <input type="hidden" name="status" value="completed">
                                <button type="submit" class="btn-admin-primary w-100" @disabled($order->payment_status !== 'paid')>
                                    <i class="bi bi-check2-circle"></i>
                                    <span>Selesaikan Pesanan {{ $order->payment_status !== 'paid' ? '(Wajib Lunas)' : '' }}</span>
                                </button>
                            </form>
                        @endif

                        <form action="{{ route('admin.orders.cancel', $order) }}" method="POST" class="pt-2 border-top mt-1" style="border-color: var(--admin-divider) !important;"
                              data-confirm
                              data-confirm-title="Batalkan Pesanan"
                              data-confirm-message="Batalkan pesanan {{ $order->order_number }} dan kembalikan stok barang fisik?"
                              data-confirm-label="Ya, Batalkan"
                              data-confirm-icon="bi-x-circle"
                              data-confirm-tone="danger">
                            @csrf
                            <input type="text" name="reason" class="admin-input w-100 mb-2 @error('reason') is-invalid @enderror" value="{{ old('reason') }}" minlength="3" placeholder="Alasan pembatalan..." required>
                            @error('reason')<div class="invalid-feedback mb-2">{{ $message }}</div>@enderror
                            <button type="submit" class="btn-admin-danger w-100 justify-content-center border" style="border-color: var(--admin-danger-bg) !important;">
                                <i class="bi bi-x-circle"></i>
                                <span>Batalkan Pesanan</span>
                            </button>
                        </form>
                    </div>
                </x-admin.card>
            @endif
        </div>
    </div>
@endsection
