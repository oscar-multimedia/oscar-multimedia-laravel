@extends('layouts.app')

@section('title', 'Detail Pesanan ' . $order->order_number)

@section('content')
    @php
        $statusLabels = [
            'new' => 'Baru',
            'in_progress' => 'Diproses',
            'ready' => $order->isPickup() ? 'Siap Diambil' : 'Siap Diantar',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
        ];
        $statusTones = [
            'new' => 'neutral',
            'in_progress' => 'warning',
            'ready' => 'warning',
            'completed' => 'success',
            'cancelled' => 'danger',
        ];
        $payLabels = [
            'paid' => 'Lunas',
            'partial' => 'DP (Sisa Rp ' . number_format($order->remaining_amount, 0, ',', '.') . ')',
            'unpaid' => 'Belum Bayar',
        ];
        $payTones = [
            'paid' => 'success',
            'partial' => 'warning',
            'unpaid' => 'danger',
        ];
        $workflowKeys = ['new', 'in_progress', 'ready', 'completed'];
        $currentStepIndex = array_search($order->status, $workflowKeys, true);
    @endphp

    <x-admin.page-header
        :title="$order->order_number"
        :subtitle="'Dibuat ' . $order->created_at->format('d M Y H:i') . ', ' . ($order->creator?->name ? 'Kasir ' . $order->creator->name : 'Order via Website')"
        :backUrl="route('admin.orders.index')">
        <x-slot:actions>
            @if($order->status === 'ready' && ($waReady = $order->whatsappReadyUrl()))
                <a href="{{ $waReady }}" target="_blank" rel="noopener" class="btn-admin-secondary">
                    <i class="bi bi-whatsapp" style="color: var(--admin-success-text);"></i>
                    <span>Kabari Siap</span>
                </a>
            @endif

            <div class="dropdown">
                <button type="button"
                        class="btn-admin-secondary admin-dropdown-trigger"
                        data-bs-toggle="dropdown"
                        aria-expanded="false">
                    <i class="bi bi-send"></i>
                    <span>Kirim Nota</span>
                    <i class="bi bi-chevron-down admin-ss-trigger-caret ms-1"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end admin-dropdown-menu">
                    <li>
                        @if($order->customer_email)
                            <form action="{{ route('admin.orders.send-invoice-email', $order) }}" method="POST">
                                @csrf
                                <button type="submit" class="admin-ss-option">
                                    <i class="bi bi-envelope text-muted"></i>
                                    <span class="min-w-0">
                                        <span class="d-block">Kirim ke Email</span>
                                        <small class="d-block text-muted text-truncate" style="max-width: 190px; font-size: 0.72rem;">{{ $order->customer_email }}</small>
                                    </span>
                                </button>
                            </form>
                        @else
                            <span class="admin-ss-option disabled">
                                <i class="bi bi-envelope"></i>
                                <span>Kirim ke Email (Belum diisi)</span>
                            </span>
                        @endif
                    </li>
                    <li>
                        @if($waSummary = $order->whatsappSummaryUrl())
                            <a href="{{ $waSummary }}" target="_blank" rel="noopener" class="admin-ss-option">
                                <i class="bi bi-whatsapp" style="color: var(--admin-success-text);"></i>
                                <span>Kirim ke WhatsApp</span>
                            </a>
                        @else
                            <span class="admin-ss-option disabled">
                                <i class="bi bi-whatsapp"></i>
                                <span>Kirim ke WhatsApp (Belum diisi)</span>
                            </span>
                        @endif
                    </li>
                    <li><hr class="dropdown-divider my-1" style="border-color: var(--admin-divider);"></li>
                    <li>
                        <button type="button" id="copyWaNotaBtn" class="admin-ss-option">
                            <i class="bi bi-clipboard text-muted"></i>
                            <span>Salin Teks Nota</span>
                        </button>
                    </li>
                </ul>
            </div>

            <a href="{{ route('admin.orders.receipt', $order) }}" target="_blank" class="btn-admin-primary">
                <i class="bi bi-printer"></i>
                <span>Cetak Nota</span>
            </a>
        </x-slot:actions>
    </x-admin.page-header>

    @if($errors->any())
        <div class="alert alert-danger py-2 small mb-3">{{ $errors->first() }}</div>
    @endif

    {{-- Single Unified Order Sheet (Variant 2A) --}}
    <div class="admin-card overflow-hidden">

        {{-- Bar 1: Status Auto-Save Dropdown + Cancel Modal Trigger --}}
        @if($order->status !== 'cancelled')
            <div class="admin-order-toolbar">
                <div class="d-flex flex-wrap align-items-center gap-2 gap-md-3">
                    <form id="orderStatusForm" action="{{ route('admin.orders.status', $order) }}" method="POST" class="d-flex flex-wrap align-items-center gap-2">
                        @csrf
                        @method('PATCH')
                        <label for="orderStatusSelect" class="small fw-semibold mb-0" style="color: var(--admin-muted);">Tahap Pesanan:</label>
                        <select name="status"
                                id="orderStatusSelect"
                                class="form-select admin-order-status-select"
                                data-current-status="{{ $order->status }}"
                                data-is-paid="{{ $order->payment_status === 'paid' ? '1' : '0' }}">
                            <option value="new" @selected($order->status === 'new')>1. Baru</option>
                            <option value="in_progress" @selected($order->status === 'in_progress')>2. Diproses</option>
                            <option value="ready" @selected($order->status === 'ready')>3. {{ $order->isPickup() ? 'Siap Diambil' : 'Siap Diantar' }}</option>
                            <option value="completed" @selected($order->status === 'completed') @disabled($order->payment_status !== 'paid')>
                                4. Selesai{{ $order->payment_status !== 'paid' ? ' (Wajib Lunas)' : '' }}
                            </option>
                        </select>
                    </form>

                    @if($currentStepIndex !== false)
                        <div class="admin-order-mini-dots" title="Progres tahap pesanan">
                            @foreach($workflowKeys as $idx => $key)
                                <span class="{{ $idx < $currentStepIndex ? 'done' : ($idx === $currentStepIndex ? 'current' : '') }}"></span>
                            @endforeach
                        </div>
                    @endif

                    <span class="d-none d-sm-inline" style="font-size: 0.74rem; color: var(--admin-muted);">
                        Otomatis tersimpan saat diganti
                    </span>
                </div>

                @if(in_array($order->status, ['new', 'in_progress', 'ready'], true))
                    <button type="button"
                            class="btn-admin-danger"
                            data-bs-toggle="modal"
                            data-bs-target="#cancelOrderModal">
                        <i class="bi bi-x-circle"></i>
                        <span>Batalkan Pesanan</span>
                    </button>
                @endif
            </div>
        @else
            <div class="admin-order-toolbar admin-order-toolbar-cancelled">
                <div class="d-flex align-items-center gap-2 small fw-semibold" style="color: var(--admin-danger-text);">
                    <i class="bi bi-x-octagon-fill"></i>
                    <span>Pesanan Dibatalkan</span>
                    @if($order->cancelled_at)
                        <span class="fw-normal">pada {{ $order->cancelled_at->format('d M Y H:i') }}</span>
                    @endif
                </div>
                <x-admin.badge tone="danger">Dibatalkan</x-admin.badge>
            </div>
        @endif

        {{-- Bar 2: Meta Info Pelanggan & Ringkasan Status --}}
        <div class="admin-order-meta-strip">
            <div>
                <div class="admin-order-meta-label">Pelanggan, WA &amp; Email</div>
                <div class="fw-semibold" style="color: var(--admin-text);">{{ $order->customer_name }}</div>
                <div style="font-size: 0.76rem; color: var(--admin-muted);">
                    @if($order->customer_phone)
                        <span class="tabular-nums">{{ $order->customer_phone }}</span>
                    @else
                        <span>WA belum diisi</span>
                        @if($order->status !== 'cancelled')
                            (<a href="#" class="text-decoration-none fw-semibold" style="color: var(--admin-gold-text);" data-bs-toggle="modal" data-bs-target="#editCustomerModal">Isi WA</a>)
                        @endif
                    @endif
                </div>
                @if($order->customer_email)
                    <div style="font-size: 0.74rem; color: var(--admin-muted);">{{ $order->customer_email }}</div>
                @endif
            </div>

            <div>
                <div class="admin-order-meta-label">Sumber Order</div>
                <div class="fw-semibold" style="color: var(--admin-text);">{{ $order->channelLabel() }}</div>
                <div style="font-size: 0.76rem; color: var(--admin-muted);">
                    {{ $order->creator ? 'Kasir: ' . $order->creator->name : 'Pelanggan Online' }}
                </div>
            </div>

            <div>
                <div class="admin-order-meta-label">Pengambilan{{ $order->isDelivery() ? ' & Alamat' : '' }}</div>
                <div class="fw-semibold" style="color: var(--admin-text);">{{ $order->isPickup() ? 'Ambil di Toko' : 'Diantar' }}</div>
                @if($order->isDelivery() && $order->shipping_address)
                    <div style="font-size: 0.76rem; color: var(--admin-muted);">{{ $order->shipping_address }}</div>
                @endif
                @if($order->notes)
                    <div style="font-size: 0.75rem; color: var(--admin-muted);" class="mt-1">Catatan: {{ $order->notes }}</div>
                @endif
            </div>

            <div class="d-flex flex-column align-items-sm-end justify-content-between gap-2">
                <div class="d-flex flex-wrap gap-1 justify-content-sm-end">
                    <x-admin.badge :tone="$statusTones[$order->status] ?? 'neutral'">
                        {{ $statusLabels[$order->status] ?? strtoupper($order->status) }}
                    </x-admin.badge>
                    <x-admin.badge :tone="$payTones[$order->payment_status] ?? 'neutral'">
                        {{ $payLabels[$order->payment_status] ?? strtoupper($order->payment_status) }}
                    </x-admin.badge>
                </div>
                @if($order->status !== 'cancelled')
                    <button type="button"
                            class="btn-admin-secondary py-1 px-2"
                            style="font-size: 0.78rem;"
                            data-bs-toggle="modal"
                            data-bs-target="#editCustomerModal">
                        <i class="bi bi-pencil-square"></i>
                        <span>Edit Info Pelanggan</span>
                    </button>
                @endif
            </div>
        </div>

        {{-- Bar 3: Rincian Item Pesanan & Total --}}
        <div class="admin-order-section-head" style="border-top: none;">
            <h2 class="mb-0 fw-semibold d-flex align-items-center gap-2" style="font-size: 0.88rem; color: var(--admin-text);">
                <i class="bi bi-receipt" style="color: var(--admin-gold-text);"></i>
                <span>Rincian Item Pesanan</span>
            </h2>
            <x-admin.badge tone="neutral">{{ $order->items->count() }} item</x-admin.badge>
        </div>
        <div class="table-responsive">
            <table class="table admin-table align-middle mb-0">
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
                                @if(!empty($item->selected_options))
                                    <div style="font-size: 0.74rem; color: var(--admin-gold-text);">{{ \App\Models\OrderItem::formatOptionsList($item->selected_options) }}</div>
                                @endif
                                @if($item->notes)
                                    <div style="font-size: 0.74rem; color: var(--admin-muted);">{{ $item->notes }}</div>
                                @endif
                                @if($item->design_file_path || $item->design_link)
                                    <div class="d-flex flex-wrap gap-1 mt-1">
                                        @if($item->design_file_path)
                                            <a href="{{ cloudinary_url($item->design_file_path) }}" target="_blank" rel="noopener noreferrer"
                                               class="btn-admin-secondary py-0 px-2" style="font-size: 0.72rem;">
                                                <i class="bi bi-file-earmark-arrow-down"></i>
                                                <span>File Desain</span>
                                            </a>
                                        @endif
                                        @if($item->design_link)
                                            <a href="{{ $item->design_link }}" target="_blank" rel="noopener noreferrer"
                                               class="btn-admin-secondary py-0 px-2" style="font-size: 0.72rem;">
                                                <i class="bi bi-link-45deg"></i>
                                                <span>Link Desain</span>
                                            </a>
                                        @endif
                                    </div>
                                @endif
                            </td>
                            <td class="text-end tabular-nums text-nowrap">Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                            <td class="text-center tabular-nums text-nowrap">{{ $item->quantity }}</td>
                            <td class="text-end tabular-nums fw-semibold text-nowrap">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-3 border-top" style="border-color: var(--admin-divider) !important; background-color: var(--admin-bg);">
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
            @if($order->shipping_cost > 0)
                <div class="d-flex justify-content-between small mb-1">
                    <span style="color: var(--admin-muted);">Ongkos Kirim</span>
                    <span class="tabular-nums">Rp {{ number_format($order->shipping_cost, 0, ',', '.') }}</span>
                </div>
            @endif
            <div class="d-flex justify-content-between fw-semibold pt-2 mt-1 border-top" style="border-color: var(--admin-border) !important; font-size: 0.98rem;">
                <span>Total Tagihan</span>
                <span class="tabular-nums">Rp {{ number_format($order->total, 0, ',', '.') }}</span>
            </div>
        </div>

        @if($order->paymentProofs->isNotEmpty())
            {{-- Bar 3.5: Verifikasi Bukti Pembayaran Online --}}
            <div class="admin-order-section-head">
                <h2 class="mb-0 fw-semibold d-flex align-items-center gap-2" style="font-size: 0.88rem; color: var(--admin-text);">
                    <i class="bi bi-shield-check" style="color: var(--admin-gold-text);"></i>
                    <span>Verifikasi Bukti Pembayaran</span>
                </h2>
                <x-admin.badge :tone="$order->paymentProofs->where('status', 'pending')->isNotEmpty() ? 'warning' : 'neutral'">
                    {{ $order->paymentProofs->where('status', 'pending')->count() }} menunggu
                </x-admin.badge>
            </div>
            <div class="p-3 d-flex flex-column gap-3" style="background-color: var(--admin-bg);">
                @foreach($order->paymentProofs as $proof)
                    @php
                        $proofTone = match($proof->status) {
                            'approved' => 'success',
                            'rejected' => 'danger',
                            default => 'warning',
                        };
                        $proofLabel = match($proof->status) {
                            'approved' => 'Disetujui',
                            'rejected' => 'Ditolak',
                            default => 'Menunggu Verifikasi',
                        };
                    @endphp
                    <div class="p-3 rounded-3 border bg-white d-flex flex-column flex-md-row gap-3 align-items-md-center justify-content-between">
                        <div class="d-flex align-items-start gap-3">
                            <a href="{{ cloudinary_url($proof->proof_image_path) }}" target="_blank" rel="noopener noreferrer" class="flex-shrink-0">
                                <img src="{{ cloudinary_url($proof->proof_image_path, 'f_webp,q_auto:eco,w_140,c_limit') }}"
                                     alt="Bukti #{{ $proof->id }}"
                                     class="rounded-2 border"
                                     style="width: 72px; height: 72px; object-fit: cover;">
                            </a>
                            <div class="small">
                                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                    <span class="fw-bold tabular-nums">Rp {{ number_format($proof->claimed_amount, 0, ',', '.') }}</span>
                                    <x-admin.badge tone="neutral">{{ strtoupper($proof->method) }}</x-admin.badge>
                                    <x-admin.badge :tone="$proofTone">{{ $proofLabel }}</x-admin.badge>
                                </div>
                                <div style="color: var(--admin-muted);">
                                    Diunggah {{ $proof->created_at->format('d M Y H:i') }}
                                    @if($proof->verifier)
                                        , diverifikasi oleh {{ $proof->verifier->name }}
                                    @endif
                                </div>
                                @if($proof->notes)
                                    <div style="color: var(--admin-muted);">Catatan: {{ $proof->notes }}</div>
                                @endif
                                @if($proof->rejection_reason)
                                    <div class="mt-1" style="color: var(--admin-danger-text);">Alasan ditolak: {{ $proof->rejection_reason }}</div>
                                @endif
                                <div class="mt-1">
                                    <a href="{{ cloudinary_url($proof->proof_image_path) }}" target="_blank" rel="noopener noreferrer" class="text-decoration-none fw-semibold" style="color: var(--admin-gold-text);">
                                        <i class="bi bi-box-arrow-up-right me-1"></i>Buka Gambar Penuh
                                    </a>
                                </div>
                            </div>
                        </div>

                        @if($proof->isPending() && $order->status !== 'cancelled')
                            <div class="d-flex flex-column flex-sm-row align-items-stretch align-items-sm-end gap-2">
                                <form action="{{ route('admin.orders.proofs.approve', [$order, $proof]) }}"
                                      method="POST"
                                      data-confirm="1"
                                      data-confirm-tone="warning"
                                      data-confirm-title="Setujui Bukti Pembayaran?"
                                      data-confirm-message="Pembayaran sebesar nominal terverifikasi akan dicatat dan stok barang (jika belum dipotong) akan dikurangi otomatis."
                                      data-confirm-label="Ya, Setujui"
                                      data-confirm-icon="bi-check2-circle"
                                      class="d-flex flex-wrap align-items-end gap-2">
                                    @csrf
                                    <div>
                                        <label for="verifiedAmount-{{ $proof->id }}" class="form-label mb-1" style="font-size: 0.72rem; color: var(--admin-muted);">Nominal Disetujui</label>
                                        <input type="number"
                                               id="verifiedAmount-{{ $proof->id }}"
                                               name="verified_amount"
                                               min="1"
                                               max="{{ max(1, $order->remaining_amount) }}"
                                               value="{{ min($proof->claimed_amount, max(1, $order->remaining_amount)) }}"
                                               class="admin-input tabular-nums"
                                               style="width: 145px;"
                                               required>
                                    </div>
                                    <button type="submit" class="btn-admin-primary btn-admin-sm">
                                        <i class="bi bi-check2-circle"></i>
                                        <span>Setujui Pembayaran</span>
                                    </button>
                                </form>

                                <button type="button"
                                        class="btn-admin-danger btn-admin-sm"
                                        data-reject-proof-url="{{ route('admin.orders.proofs.reject', [$order, $proof]) }}"
                                        data-bs-toggle="modal"
                                        data-bs-target="#rejectProofModal">
                                    <i class="bi bi-x-circle"></i>
                                    <span>Tolak Bukti</span>
                                </button>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif

        {{-- Bar 4: Riwayat Pembayaran & Inline Form Pelunasan --}}
        <div class="admin-order-section-head">
            <h2 class="mb-0 fw-semibold d-flex align-items-center gap-2" style="font-size: 0.88rem; color: var(--admin-text);">
                <i class="bi bi-wallet2" style="color: var(--admin-gold-text);"></i>
                <span>Riwayat Pembayaran (DP &amp; Pelunasan)</span>
            </h2>
            <x-admin.badge :tone="$payTones[$order->payment_status] ?? 'neutral'">
                {{ $payLabels[$order->payment_status] ?? strtoupper($order->payment_status) }}
            </x-admin.badge>
        </div>
        <div class="table-responsive">
            <table class="table admin-table align-middle mb-0">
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
                            <td class="text-nowrap" style="color: var(--admin-muted);">{{ $payment->paid_at->format('d M Y H:i') }}</td>
                            <td class="text-nowrap">
                                <x-admin.badge tone="neutral">
                                    {{ match($payment->type) { 'full' => 'Lunas', 'down_payment' => 'DP', 'settlement' => 'Pelunasan', default => $payment->type } }}
                                </x-admin.badge>
                            </td>
                            <td class="text-nowrap">{{ strtoupper($payment->method) }}</td>
                            <td>{{ $payment->receiver?->name ?? '-' }}</td>
                            <td class="text-end tabular-nums fw-semibold text-nowrap">Rp {{ number_format($payment->amount, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <x-admin.empty-state
                            icon="bi-wallet2"
                            title="Belum ada pembayaran"
                            description="Catat pembayaran DP atau pelunasan melalui form di bawah."
                            colspan="5" />
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($order->status !== 'cancelled' && $order->remaining_amount > 0)
            <div class="admin-order-unpaid-bar">
                <div class="small fw-semibold mb-2 d-flex align-items-center gap-2" style="color: var(--admin-danger-text);">
                    <i class="bi bi-exclamation-circle"></i>
                    <span>Sisa Tagihan <strong class="tabular-nums">Rp {{ number_format($order->remaining_amount, 0, ',', '.') }}</strong> (Catat Pelunasan / DP Tambahan)</span>
                </div>
                <form action="{{ route('admin.orders.payments.store', $order) }}" method="POST" class="row g-2 align-items-end">
                    @csrf
                    <div class="col-12 col-sm-6 col-lg-3">
                        <label for="payAmountInput" class="form-label small fw-medium mb-1">Nominal (Rp)</label>
                        <input type="number" id="payAmountInput" name="amount" class="admin-input tabular-nums w-100 @error('amount') is-invalid @enderror" min="1" max="{{ $order->remaining_amount }}" value="{{ old('amount', $order->remaining_amount) }}" required>
                        @error('amount')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 col-sm-6 col-lg-3">
                        <label for="payMethodSelect" class="form-label small fw-medium mb-1">Metode</label>
                        <select id="payMethodSelect" name="method" class="admin-input form-select w-100" required>
                            <option value="cash" @selected(old('method') === 'cash')>Cash</option>
                            <option value="transfer" @selected(old('method') === 'transfer')>Transfer Bank</option>
                            <option value="qris" @selected(old('method') === 'qris')>QRIS</option>
                        </select>
                    </div>
                    <div class="col-12 col-sm-8 col-lg-4">
                        <label for="payNotesInput" class="form-label small fw-medium mb-1">Catatan (Opsional)</label>
                        <input type="text" id="payNotesInput" name="notes" class="admin-input w-100" value="{{ old('_customer_edit') ? '' : old('notes') }}" placeholder="Contoh: Pelunasan cash">
                    </div>
                    <div class="col-12 col-sm-4 col-lg-2">
                        <button type="submit" class="btn-admin-primary w-100">
                            <i class="bi bi-check2"></i>
                            <span>Bayar</span>
                        </button>
                    </div>
                </form>
            </div>
        @endif
    </div>

    {{-- Modal Edit Informasi Pelanggan --}}
    @if($order->status !== 'cancelled')
        <x-admin.modal id="editCustomerModal" title="Edit Informasi Pelanggan" size="md" formId="editCustomerForm" submitLabel="Simpan Perubahan">
            <form id="editCustomerForm" action="{{ route('admin.orders.customer.update', $order) }}" method="POST" class="d-flex flex-column gap-3">
                @csrf
                @method('PATCH')
                <input type="hidden" name="_customer_edit" value="1">
                <div>
                    <label for="editCustomerName" class="form-label small fw-medium mb-1">Nama Pelanggan <span class="text-danger">*</span></label>
                    <input type="text"
                           id="editCustomerName"
                           name="customer_name"
                           class="admin-input w-100 @if(old('_customer_edit')) @error('customer_name') is-invalid @enderror @endif"
                           value="{{ old('_customer_edit') ? old('customer_name', $order->customer_name) : $order->customer_name }}"
                           required
                           minlength="2"
                           maxlength="100"
                           placeholder="Nama pembeli / instansi">
                    @if(old('_customer_edit'))
                        @error('customer_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    @endif
                </div>

                <div>
                    <label for="editCustomerPhone" class="form-label small fw-medium mb-1">No. WhatsApp / HP</label>
                    <input type="tel"
                           id="editCustomerPhone"
                           name="customer_phone"
                           class="admin-input w-100 @if(old('_customer_edit')) @error('customer_phone') is-invalid @enderror @endif"
                           value="{{ old('_customer_edit') ? old('customer_phone', $order->customer_phone) : $order->customer_phone }}"
                           inputmode="numeric"
                           data-digits-only
                           maxlength="15"
                           placeholder="Contoh: 081234567890 (hanya angka)">
                    <div class="form-text" style="font-size: 0.74rem; color: var(--admin-muted);">Kosongkan jika tidak ada. Hanya angka 8-15 digit.</div>
                    @if(old('_customer_edit'))
                        @error('customer_phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    @endif
                </div>

                <div>
                    <label for="editCustomerEmail" class="form-label small fw-medium mb-1">Email Pelanggan</label>
                    <input type="email"
                           id="editCustomerEmail"
                           name="customer_email"
                           class="admin-input w-100 @if(old('_customer_edit')) @error('customer_email') is-invalid @enderror @endif"
                           value="{{ old('_customer_edit') ? old('customer_email', $order->customer_email) : $order->customer_email }}"
                           maxlength="255"
                           placeholder="nama@email.com (opsional)">
                    @if(old('_customer_edit'))
                        @error('customer_email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    @endif
                </div>

                @if($order->isDelivery())
                    <div>
                        <label for="editShippingAddress" class="form-label small fw-medium mb-1">Alamat Pengiriman <span class="text-danger">*</span></label>
                        <textarea id="editShippingAddress"
                                  name="shipping_address"
                                  rows="2"
                                  required
                                  maxlength="1000"
                                  class="admin-input w-100 @if(old('_customer_edit')) @error('shipping_address') is-invalid @enderror @endif"
                                  placeholder="Alamat lengkap pengiriman">{{ old('_customer_edit') ? old('shipping_address', $order->shipping_address) : $order->shipping_address }}</textarea>
                        @if(old('_customer_edit'))
                            @error('shipping_address')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        @endif
                    </div>
                @endif

                <div>
                    <label for="editOrderNotes" class="form-label small fw-medium mb-1">Catatan Pesanan</label>
                    <textarea id="editOrderNotes"
                              name="notes"
                              rows="2"
                              maxlength="1000"
                              class="admin-input w-100 @if(old('_customer_edit')) @error('notes') is-invalid @enderror @endif"
                              placeholder="Catatan tambahan pesanan (opsional)">{{ old('_customer_edit') ? old('notes', $order->notes) : $order->notes }}</textarea>
                    @if(old('_customer_edit'))
                        @error('notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    @endif
                </div>
            </form>
        </x-admin.modal>
    @endif

    {{-- Modal Tolak Bukti Pembayaran --}}
    @if($order->status !== 'cancelled' && $order->paymentProofs->where('status', 'pending')->isNotEmpty())
        @php $firstPendingProof = $order->paymentProofs->where('status', 'pending')->first(); @endphp
        <x-admin.modal id="rejectProofModal" title="Tolak Bukti Pembayaran" size="md">
            <form id="rejectProofForm"
                  action="{{ old('_reject_proof_action', route('admin.orders.proofs.reject', [$order, $firstPendingProof])) }}"
                  method="POST"
                  class="d-flex flex-column gap-2">
                @csrf
                <input type="hidden" name="_reject_proof_action" id="rejectProofActionField" value="{{ old('_reject_proof_action', route('admin.orders.proofs.reject', [$order, $firstPendingProof])) }}">
                <p class="small mb-2" style="color: var(--admin-muted);">
                    Tuliskan alasan penolakan agar pelanggan dapat mengunggah ulang bukti pembayaran yang benar.
                </p>
                <div>
                    <label for="rejectionReasonInput" class="form-label small fw-medium mb-1">Alasan Penolakan <span class="text-danger">*</span></label>
                    <textarea id="rejectionReasonInput"
                              name="rejection_reason"
                              rows="3"
                              required
                              minlength="3"
                              maxlength="255"
                              class="admin-input w-100 @error('rejection_reason') is-invalid @enderror"
                              placeholder="Contoh: Foto buram / nominal transfer tidak sesuai...">{{ old('rejection_reason') }}</textarea>
                    @error('rejection_reason')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </form>
            <x-slot:footer>
                <button type="button" class="btn-admin-secondary" data-bs-dismiss="modal">
                    <i class="bi bi-x-lg"></i>
                    <span>Tutup</span>
                </button>
                <button type="submit" form="rejectProofForm" class="btn-admin-danger-solid">
                    <i class="bi bi-x-circle"></i>
                    <span>Tolak Bukti</span>
                </button>
            </x-slot:footer>
        </x-admin.modal>
    @endif

    {{-- Modal Batalkan Pesanan --}}
    @if(in_array($order->status, ['new', 'in_progress', 'ready'], true))
        <x-admin.modal id="cancelOrderModal" title="Batalkan Pesanan" size="md">
            <form id="cancelOrderForm" action="{{ route('admin.orders.cancel', $order) }}" method="POST" class="d-flex flex-column gap-2">
                @csrf
                <p class="small mb-2" style="color: var(--admin-muted);">
                    Pesanan <strong>{{ $order->order_number }}</strong> akan dibatalkan dan stok barang fisik (jika ada) akan dikembalikan otomatis.
                </p>
                <div>
                    <label for="cancelReasonInput" class="form-label small fw-medium mb-1">Alasan Pembatalan <span class="text-danger">*</span></label>
                    <textarea id="cancelReasonInput"
                              name="reason"
                              rows="3"
                              required
                              minlength="3"
                              maxlength="255"
                              class="admin-input w-100 @error('reason') is-invalid @enderror"
                              placeholder="Contoh: Pelanggan membatalkan pesanan / salah input item...">{{ old('reason') }}</textarea>
                    @error('reason')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </form>
            <x-slot:footer>
                <button type="button" class="btn-admin-secondary" data-bs-dismiss="modal">
                    <i class="bi bi-x-lg"></i>
                    <span>Tutup</span>
                </button>
                <button type="submit" form="cancelOrderForm" class="btn-admin-danger-solid">
                    <i class="bi bi-x-circle"></i>
                    <span>Ya, Batalkan</span>
                </button>
            </x-slot:footer>
        </x-admin.modal>
    @endif

    <script type="application/json" id="waNotaPayload">@json($order->whatsappSummaryText())</script>
@endsection

@push('scripts')
<script>
    (function () {
        // 1. Copy WhatsApp Receipt Text
        const copyBtn = document.getElementById('copyWaNotaBtn');
        const payloadEl = document.getElementById('waNotaPayload');
        if (copyBtn && payloadEl) {
            const defaultHtml = copyBtn.innerHTML;
            copyBtn.addEventListener('click', async function () {
                let text = '';
                try {
                    text = JSON.parse(payloadEl.textContent || '""');
                } catch (_) {
                    text = '';
                }
                if (!text) return;

                let copied = false;
                if (navigator.clipboard && window.isSecureContext) {
                    try {
                        await navigator.clipboard.writeText(text);
                        copied = true;
                    } catch (_) {
                        copied = false;
                    }
                }

                if (!copied) {
                    const ta = document.createElement('textarea');
                    ta.value = text;
                    ta.setAttribute('readonly', '');
                    ta.style.position = 'fixed';
                    ta.style.opacity = '0';
                    document.body.appendChild(ta);
                    ta.select();
                    try {
                        copied = document.execCommand('copy');
                    } catch (_) {
                        copied = false;
                    }
                    document.body.removeChild(ta);
                }

                if (copied) {
                    copyBtn.innerHTML = '<i class="bi bi-check2" style="color: var(--admin-success-text);"></i><span>Tersalin!</span>';
                    setTimeout(() => {
                        copyBtn.innerHTML = defaultHtml;
                    }, 2000);

                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            toast: true,
                            position: 'top-end',
                            icon: 'success',
                            title: 'Teks nota berhasil disalin.',
                            showConfirmButton: false,
                            timer: 2000,
                            timerProgressBar: true
                        });
                    }
                }
            });
        }

        // 2. Auto-Save Status Dropdown (dengan konfirmasi khusus tahap Selesai)
        const statusSelect = document.getElementById('orderStatusSelect');
        const statusForm = document.getElementById('orderStatusForm');
        if (statusSelect && statusForm) {
            statusSelect.addEventListener('change', function () {
                const nextStatus = statusSelect.value;
                const prevStatus = statusSelect.dataset.currentStatus || '';
                if (nextStatus === prevStatus) return;

                if (nextStatus === 'completed' && typeof Swal !== 'undefined') {
                    Swal.fire({
                        title: 'Selesaikan Pesanan?',
                        text: 'Pastikan pesanan sudah diserahkan/diterima oleh pelanggan.',
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonText: 'Ya, Selesaikan',
                        cancelButtonText: 'Batal',
                        confirmButtonColor: '#D9A426',
                        reverseButtons: true
                    }).then((result) => {
                        if (result.isConfirmed) {
                            statusForm.submit();
                        } else {
                            statusSelect.value = prevStatus;
                        }
                    });
                    return;
                }

                statusForm.submit();
            });
        }

        // 3. Re-open modal automatically when validation fails inside modal
        document.querySelectorAll('[data-reject-proof-url]').forEach((btn) => {
            btn.addEventListener('click', function () {
                const url = btn.getAttribute('data-reject-proof-url');
                const form = document.getElementById('rejectProofForm');
                const actionField = document.getElementById('rejectProofActionField');
                if (form && url) form.action = url;
                if (actionField && url) actionField.value = url;
            });
        });

        @if(old('_customer_edit') && $errors->any())
            const editModalEl = document.getElementById('editCustomerModal');
            if (editModalEl && typeof bootstrap !== 'undefined') {
                bootstrap.Modal.getOrCreateInstance(editModalEl).show();
            }
        @elseif($errors->has('rejection_reason'))
            const rejectProofModalEl = document.getElementById('rejectProofModal');
            if (rejectProofModalEl && typeof bootstrap !== 'undefined') {
                bootstrap.Modal.getOrCreateInstance(rejectProofModalEl).show();
            }
        @elseif($errors->has('reason'))
            const cancelModalEl = document.getElementById('cancelOrderModal');
            if (cancelModalEl && typeof bootstrap !== 'undefined') {
                bootstrap.Modal.getOrCreateInstance(cancelModalEl).show();
            }
        @endif
    })();
</script>
@endpush
