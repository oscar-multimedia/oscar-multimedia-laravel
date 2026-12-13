@extends('layouts.guest')

@section('title', 'Detail Pesanan ' . $order->order_number . ' - Oscar Multimedia')

@section('content')
@php
    $steps = [
        'new' => '1. Pesanan Masuk',
        'in_progress' => '2. Diproses',
        'ready' => $order->isPickup() ? '3. Siap Diambil' : '3. Siap Diantar',
        'completed' => '4. Selesai',
    ];
    $stepKeys = array_keys($steps);
    $currentIdx = array_search($order->status, $stepKeys, true);

    $waLink = !empty($kontak?->whatsapp_link) ? $kontak->whatsapp_link : 'https://wa.me/628112890087';
    $waMessage = "Halo Admin Oscar Multimedia, saya ingin konfirmasi pesanan *{$order->order_number}* atas nama {$order->customer_name}.";
    $waConfirmUrl = $waLink . (str_contains($waLink, '?') ? '&' : '?') . 'text=' . urlencode($waMessage);
@endphp

<div class="container py-4">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
        <div>
            <a href="{{ route('customer.orders.index') }}" class="small text-decoration-none text-muted d-inline-block mb-1">
                <i class="bi bi-arrow-left me-1"></i>Kembali ke Pesanan Saya
            </a>
            <h1 class="h3 fw-bold mb-0 font-monospace" style="color: #1e1b16;">{{ $order->order_number }}</h1>
            <div class="small text-muted">Dibuat pada {{ $order->created_at->format('d M Y, H:i') }} WIB</div>
        </div>
        <a href="{{ $waConfirmUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-success fw-semibold rounded-pill px-3">
            <i class="bi bi-whatsapp me-1"></i>Konfirmasi ke WhatsApp Admin
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show rounded-3 mb-3" role="alert" data-auto-dismiss="3500">
            <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger rounded-3 mb-3">{{ $errors->first() }}</div>
    @endif

    {{-- Progress Tracker --}}
    <div class="card border rounded-4 shadow-sm mb-4">
        <div class="card-body p-3 p-md-4">
            @if($order->status === 'cancelled')
                <div class="alert alert-danger mb-0 d-flex align-items-center gap-2">
                    <i class="bi bi-x-octagon-fill fs-5"></i>
                    <div>
                        <strong>Pesanan Dibatalkan</strong>
                        @if($order->cancelled_at)
                            <span class="small">({{ $order->cancelled_at->format('d M Y H:i') }})</span>
                        @endif
                    </div>
                </div>
            @else
                <div class="row g-2">
                    @foreach($steps as $idxKey => $label)
                        @php
                            $stepPos = array_search($idxKey, $stepKeys, true);
                            $isDone = $currentIdx !== false && $stepPos < $currentIdx;
                            $isCurrent = $currentIdx !== false && $stepPos === $currentIdx;
                        @endphp
                        <div class="col-6 col-md-3">
                            <div class="rounded-3 p-2 text-center small fw-semibold border {{ $isCurrent ? 'bg-warning-subtle border-warning text-dark' : ($isDone ? 'bg-success-subtle border-success-subtle text-success' : 'bg-light text-muted') }}">
                                {{ $label }}
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <div class="row g-4">
        {{-- Kiri: Item, Pelanggan & Pembayaran --}}
        <div class="col-12 col-lg-7 d-flex flex-column gap-4">
            {{-- Rincian Item --}}
            <div class="card border rounded-4 shadow-sm">
                <div class="card-body p-4">
                    <h2 class="h6 fw-bold mb-3 pb-2 border-bottom">Rincian Item Pesanan</h2>
                    <div class="d-flex flex-column gap-3">
                        @foreach($order->items as $item)
                            <div class="border-bottom pb-3">
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <div class="min-w-0">
                                        <div class="fw-bold">{{ $item->product_name }}</div>
                                        <div class="small text-muted">{{ $item->quantity }} x Rp {{ number_format($item->unit_price, 0, ',', '.') }}</div>
                                    </div>
                                    <div class="fw-bold text-nowrap">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</div>
                                </div>
                                @if(!empty($item->selected_options))
                                    <div class="small text-muted mt-1" style="overflow-wrap: anywhere;">{{ \App\Models\OrderItem::formatOptionsList($item->selected_options) }}</div>
                                @endif
                                @if($item->notes)
                                    <div class="small text-muted mt-1" style="overflow-wrap: anywhere;">Catatan {{ $item->notes }}</div>
                                @endif
                                <div class="d-flex flex-wrap gap-2 mt-2">
                                    @if($item->design_file_path)
                                        <a href="{{ cloudinary_url($item->design_file_path) }}" target="_blank" rel="noopener noreferrer"
                                           class="btn btn-sm btn-outline-dark py-0 px-2" style="font-size: 0.78rem;">
                                            <i class="bi bi-file-earmark-arrow-down me-1"></i>Lihat File Desain
                                        </a>
                                    @endif
                                    @if($item->design_link)
                                        <a href="{{ $item->design_link }}" target="_blank" rel="noopener noreferrer"
                                           class="btn btn-sm btn-outline-secondary py-0 px-2" style="font-size: 0.78rem;">
                                            <i class="bi bi-link-45deg me-1"></i>Buka Link Desain
                                        </a>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="pt-2">
                        <div class="d-flex justify-content-between small text-muted mb-1">
                            <span>Subtotal</span>
                            <span>Rp {{ number_format($order->subtotal, 0, ',', '.') }}</span>
                        </div>
                        @if($order->discount > 0)
                            <div class="d-flex justify-content-between small text-success mb-1">
                                <span>Diskon</span>
                                <span>- Rp {{ number_format($order->discount, 0, ',', '.') }}</span>
                            </div>
                        @endif
                        @if($order->shipping_cost > 0)
                            <div class="d-flex justify-content-between small text-muted mb-1">
                                <span>Ongkos Kirim</span>
                                <span>Rp {{ number_format($order->shipping_cost, 0, ',', '.') }}</span>
                            </div>
                        @endif
                        <div class="d-flex justify-content-between fw-bold fs-5 border-top pt-2 mt-2">
                            <span>Total Tagihan</span>
                            <span>Rp {{ number_format($order->total, 0, ',', '.') }}</span>
                        </div>
                        <div class="d-flex justify-content-between small text-success mt-1">
                            <span>Sudah Terbayar</span>
                            <span>Rp {{ number_format($order->paid_amount, 0, ',', '.') }}</span>
                        </div>
                        <div class="d-flex justify-content-between fw-bold text-danger mt-1">
                            <span>Sisa Tagihan</span>
                            <span>Rp {{ number_format($order->remaining_amount, 0, ',', '.') }}</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Riwayat Bukti Pembayaran --}}
            <div class="card border rounded-4 shadow-sm">
                <div class="card-body p-4">
                    <h2 class="h6 fw-bold mb-3 pb-2 border-bottom">Riwayat Bukti Pembayaran</h2>
                    @forelse($order->paymentProofs as $proof)
                        @php
                            $proofStatusBadge = match($proof->status) {
                                'approved' => ['bg-success-subtle text-success border-success-subtle', 'Disetujui'],
                                'rejected' => ['bg-danger-subtle text-danger border-danger-subtle', 'Ditolak'],
                                default => ['bg-warning-subtle text-dark border-warning', 'Menunggu Verifikasi'],
                            };
                        @endphp
                        <div class="border rounded-3 p-3 mb-2">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                <div>
                                    <span class="fw-bold">Rp {{ number_format($proof->claimed_amount, 0, ',', '.') }}</span>
                                    <span class="badge bg-light text-dark border ms-1">{{ strtoupper($proof->method) }}</span>
                                </div>
                                <span class="badge border rounded-pill {{ $proofStatusBadge[0] }}">{{ $proofStatusBadge[1] }}</span>
                            </div>
                            <div class="small text-muted mb-2">Diunggah {{ $proof->created_at->format('d M Y H:i') }}</div>
                            @if($proof->rejection_reason)
                                <div class="alert alert-danger py-1 px-2 small mb-2">
                                    <strong>Alasan ditolak</strong> {{ $proof->rejection_reason }}
                                </div>
                            @endif
                            <a href="{{ cloudinary_url($proof->proof_image_path) }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-secondary">
                                <i class="bi bi-image me-1"></i>Lihat Bukti Transfer
                            </a>
                        </div>
                    @empty
                        <p class="small text-muted mb-0">Belum ada bukti pembayaran yang diunggah.</p>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Kanan: Info Pengiriman & Upload / Upload Ulang Bukti --}}
        <div class="col-12 col-lg-5 d-flex flex-column gap-4">
            <div class="card border rounded-4 shadow-sm">
                <div class="card-body p-4">
                    <h2 class="h6 fw-bold mb-3 pb-2 border-bottom">Info Pemesan &amp; Layanan</h2>
                    <div class="small d-flex flex-column gap-1">
                        <div><strong>Nama</strong> {{ $order->customer_name }}</div>
                        <div><strong>WhatsApp</strong> {{ $order->customer_phone ?: '-' }}</div>
                        <div><strong>Email</strong> {{ $order->customer_email ?: '-' }}</div>
                        <div><strong>Layanan</strong> {{ $order->isPickup() ? 'Ambil di Toko' : 'Diantar' }}</div>
                        @if($order->isDelivery() && $order->shipping_address)
                            <div><strong>Alamat</strong> {{ $order->shipping_address }}</div>
                        @endif
                        @if($order->notes)
                            <div><strong>Catatan</strong> {{ $order->notes }}</div>
                        @endif
                    </div>
                </div>
            </div>

            @php
                $hasPendingProof = $order->paymentProofs->contains('status', 'pending');
            @endphp

            @if($order->status !== 'cancelled' && $order->remaining_amount > 0)
                <div class="card border rounded-4 shadow-sm">
                    <div class="card-body p-4">
                        @if($hasPendingProof)
                            <h2 class="h6 fw-bold mb-3 pb-2 border-bottom">Bukti Pembayaran Menunggu Verifikasi</h2>
                            <div class="alert alert-warning mb-0 d-flex align-items-start gap-2 rounded-3">
                                <i class="bi bi-hourglass-split fs-5 mt-1"></i>
                                <div class="small">
                                    Bukti pembayaran Anda sedang dalam proses pemeriksaan oleh admin Oscar Multimedia. Anda dapat mengunggah bukti ulang jika bukti sebelumnya ditolak.
                                </div>
                            </div>
                        @else
                            <h2 class="h6 fw-bold mb-3 pb-2 border-bottom">Upload / Upload Ulang Bukti Pembayaran</h2>

                            @if(!empty($kontak?->bankAccountsList()) || !empty($kontak?->qris_image_path))
                                <div class="mb-3">
                                    @include('customer.partials.payment-card', [
                                        'kontak' => $kontak,
                                        'targetAmount' => $order->remaining_amount,
                                    ])
                                </div>
                            @endif

                            <form method="POST" action="{{ route('customer.orders.proof.store', $order) }}" enctype="multipart/form-data" class="d-flex flex-column gap-3">
                                @csrf
                                <div>
                                    <label for="payment_method" class="form-label small fw-semibold">Metode Pembayaran *</label>
                                    <select id="payment_method" name="payment_method" class="form-select" required>
                                        <option value="transfer" @selected(old('payment_method') === 'transfer')>Transfer Bank</option>
                                        <option value="qris" @selected(old('payment_method') === 'qris')>QRIS</option>
                                    </select>
                                </div>

                                <div>
                                    <span class="form-label small fw-semibold d-block">Nominal Pembayaran (Lunas)</span>
                                    <div class="bg-light border rounded-3 px-3 d-flex align-items-center fw-bold text-danger" style="height: 38px;">
                                        Rp {{ number_format($order->remaining_amount, 0, ',', '.') }}
                                    </div>
                                </div>

                                <div>
                                    <label for="proof_image" class="form-label small fw-semibold">Foto Bukti Pembayaran (maks. 2 MB) *</label>
                                    <input type="file" id="proof_image" name="proof_image" accept=".jpg,.jpeg,.png,.webp" class="form-control" required>
                                </div>

                                <div>
                                    <label for="payment_notes" class="form-label small fw-semibold">Catatan (Opsional)</label>
                                    <input type="text" id="payment_notes" name="payment_notes" maxlength="255" value="{{ old('payment_notes') }}" class="form-control" placeholder="Contoh Pelunasan sisa tagihan">
                                </div>

                                <button type="submit" class="btn fw-bold py-2 rounded-3" style="background-color: #e8b535; color: #1e1b16;">
                                    <i class="bi bi-cloud-arrow-up me-1"></i>Kirim Bukti Pembayaran
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
