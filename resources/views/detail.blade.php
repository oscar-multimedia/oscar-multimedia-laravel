@extends('layouts.guest')

@section('title', $produk->nama_produk . ' - Oscar Multimedia')

@php
    $detailImageUrl = $produk->foto 
        ? cloudinary_url($produk->foto, 'f_webp,q_auto:eco,w_600,c_limit') 
        : asset('images/default.png');

    $pricingMode = $produk->pricingMode();
    $unitLabel = $produk->unitLabel();
    $minOrderQty = max(1, (int) ($produk->min_order_qty ?? 1));
    $qtyStep = max(1, (int) ($produk->qty_step ?? 1));
    $minAreaM2 = max(0.01, (float) ($produk->min_area_m2 ?? 1.00));
    $priceTiers = $produk->normalizedPriceTiers();

    $hasFixedPrice = ($produk->kategori?->nama_kategori ?? '') != 'Desain Logo' && !empty($produk->harga) && $produk->harga > 0;
    $canOrderOnline = $produk->is_active && $hasFixedPrice && ($produk->isService() || $produk->stock > 0);
    $maxOrderQty = ($produk->isProduct() && $pricingMode !== 'sheet_fit') ? max(1, (int) $produk->stock) : 10000;
    $initialQty = max(1, (int) old('quantity', $minOrderQty));
    $initialDesignMode = old('design_mode', auth()->check() ? 'file' : 'link');

    $kontakSite = \App\Models\Kontak::first();
    $waUrl = 'https://wa.me/628112890087';
    if ($kontakSite && !empty($kontakSite->whatsapp_link)) {
        $waUrl = $kontakSite->whatsapp_link;
    }
    $waMessage = $canOrderOnline
        ? 'Halo Oscar Multimedia, saya ingin konsultasi terkait produk *' . $produk->nama_produk . '* (' . ($produk->kategori?->nama_kategori ?? 'Umum') . '). Bisa bantu rekomendasikan bahan, ukuran, atau proses pemesanannya?'
        : 'Halo Oscar Multimedia, saya ingin menanyakan ketersediaan, estimasi harga, dan pemesanan *' . $produk->nama_produk . '* (' . ($produk->kategori?->nama_kategori ?? 'Umum') . ').';
    $separator = str_contains($waUrl, '?') ? '&' : '?';
    $finalWaLink = $waUrl . $separator . 'text=' . urlencode($waMessage);

    $deskripsiItems = preg_split('/\r\n|\r|\n/', (string)$produk->deskripsi);
@endphp

@push('preload')
    @if($produk->foto)
        <link rel="preload" as="image" href="{{ $detailImageUrl }}" fetchpriority="high">
    @endif
@endpush

@section('content')
<style>
    /* === Hero Product Detail Card === */
    .product-detail-card {
        background-color: #ffffff;
        border: 1px solid rgba(0, 0, 0, 0.06);
        border-radius: 20px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.04);
        overflow: hidden;
    }

    /* === Image Showcase === */
    .product-image-showcase {
        background: linear-gradient(180deg, #fbfcfe 0%, #f1f5f9 100%);
        border: 1px solid #e2e8f0;
        border-radius: 18px;
        padding: 1.75rem;
        min-height: 320px;
        display: flex;
        align-items: center;
        justify-content: center;
        position: relative;
        overflow: hidden;
    }
    .product-hero-img {
        max-height: 380px;
        width: 100%;
        object-fit: contain;
        filter: drop-shadow(0 10px 22px rgba(0, 0, 0, 0.07));
        transition: transform 0.4s cubic-bezier(0.16, 1, 0.3, 1);
    }
    .product-image-showcase:hover .product-hero-img {
        transform: scale(1.03);
    }

    /* === Category Badge === */
    .badge-category {
        background-color: #fff8e6;
        color: #b8860b;
        border: 1px solid #f3d88a;
        font-size: 0.85rem;
        font-weight: 600;
        border-radius: 50px;
        padding: 0.45rem 1.15rem;
        display: inline-flex;
        align-items: center;
        gap: 0.55rem;
        letter-spacing: 0.02em;
        box-shadow: 0 1px 4px rgba(232, 181, 53, 0.08);
    }
    .badge-category i {
        font-size: 0.95rem;
    }

    /* === Typography === */
    .product-title {
        font-size: 1.75rem;
        font-weight: 800;
        color: #0f172a;
        letter-spacing: -0.02em;
        line-height: 1.25;
    }
    @media (min-width: 768px) {
        .product-title {
            font-size: 2.15rem;
        }
    }

    .product-price {
        color: #dc2626;
        font-size: 1.95rem;
        font-weight: 800;
        letter-spacing: -0.01em;
        line-height: 1;
    }

    .product-price-custom {
        color: #059669;
        font-size: 1.2rem;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
    }

    /* === Specifications List === */
    .spec-list {
        list-style: none;
        padding-left: 0;
        margin-bottom: 0;
    }
    .spec-item {
        display: flex;
        align-items: flex-start;
        gap: 0.75rem;
        padding: 0.4rem 0;
        color: #334155;
        font-size: 0.95rem;
        line-height: 1.5;
    }
    .spec-item span {
        flex: 1;
        min-width: 0;
        text-align: justify;
        text-justify: inter-word;
    }
    .spec-item i {
        color: #e8b535;
        font-size: 1.1rem;
        margin-top: 1px;
        flex-shrink: 0;
    }

    /* === Trust Features Strip === */
    .trust-strip {
        background-color: #f8fafc;
        border: 1px solid #eef2f6;
        border-radius: 14px;
        padding: 0.9rem 1.2rem;
    }
    .trust-item {
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }
    .trust-item i {
        color: #e8b535;
        font-size: 1.35rem;
        flex-shrink: 0;
    }
    .trust-text-title {
        font-size: 0.82rem;
        font-weight: 700;
        color: #1e293b;
        line-height: 1.2;
    }
    .trust-text-subtitle {
        font-size: 0.74rem;
        color: #64748b;
        line-height: 1.2;
    }

    /* === Action Buttons === */
    .btn-order-whatsapp {
        background: linear-gradient(135deg, #25D366 0%, #1ea952 100%);
        color: #ffffff !important;
        border: none;
        font-weight: 700;
        font-size: 1rem;
        padding: 0.8rem 1.6rem;
        border-radius: 12px;
        box-shadow: 0 4px 14px rgba(37, 211, 102, 0.32);
        transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.65rem;
    }
    .btn-order-whatsapp:hover {
        background: linear-gradient(135deg, #2be871 0%, #179346 100%);
        transform: translateY(-2px);
        box-shadow: 0 8px 24px rgba(37, 211, 102, 0.45);
        color: #ffffff !important;
    }
    .btn-order-whatsapp:active {
        transform: translateY(0);
    }

    .btn-consult-whatsapp {
        background-color: #ffffff;
        color: #16843f !important;
        border: 1.5px solid #1ea952;
        font-weight: 600;
        font-size: 0.95rem;
        padding: 0.8rem 1.4rem;
        border-radius: 12px;
        transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.6rem;
    }
    .btn-consult-whatsapp:hover {
        background-color: #effdf4;
        border-color: #16843f;
        color: #116631 !important;
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(30, 169, 82, 0.16);
    }
    .btn-consult-whatsapp:active {
        transform: translateY(0);
    }

    .btn-back-catalog {
        background-color: #ffffff;
        color: #475569 !important;
        border: 1px solid #cbd5e1;
        font-weight: 600;
        font-size: 0.86rem;
        padding: 0.45rem 1.05rem;
        border-radius: 50px;
        transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.03);
    }
    .btn-back-catalog i {
        transition: transform 0.2s ease;
    }
    .btn-back-catalog:hover {
        background-color: #f8fafc;
        border-color: #94a3b8;
        color: #0f172a !important;
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.06);
    }
    .btn-back-catalog:hover i {
        transform: translateX(-3px);
    }
    .btn-back-catalog:active {
        transform: translateY(0);
    }

    /* === View Category Button with Hover === */
    .btn-view-category {
        background-color: #fff8e6;
        color: #b8860b !important;
        border: 1px solid #f3d88a;
        font-size: 0.85rem;
        font-weight: 600;
        border-radius: 50px;
        padding: 0.45rem 1.25rem;
        display: inline-flex;
        align-items: center;
        gap: 0.55rem;
        text-decoration: none;
        transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
        box-shadow: 0 2px 6px rgba(232, 181, 53, 0.1);
    }
    .btn-view-category i {
        transition: transform 0.2s ease;
    }
    .btn-view-category:hover {
        background: linear-gradient(135deg, #e8b535 0%, #f4c842 100%);
        border-color: #e8b535;
        color: #1a1a1a !important;
        transform: translateY(-2px);
        box-shadow: 0 6px 18px rgba(232, 181, 53, 0.35);
    }
    .btn-view-category:hover i {
        transform: translateX(3px);
    }
    .btn-view-category:active {
        transform: translateY(0);
    }

    /* === Related Products Section (Consistent with produk.blade.php) === */
    .product-card {
        border-radius: 14px;
        transition: transform 0.3s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.3s cubic-bezier(0.16, 1, 0.3, 1);
        border: 1px solid rgba(0, 0, 0, 0.06);
    }
    .product-card:hover {
        transform: translateY(-6px);
        box-shadow: 0 12px 28px rgba(0, 0, 0, 0.12) !important;
    }
    .product-img-wrapper {
        position: relative;
        overflow: hidden;
    }
    .product-card-img {
        height: 200px;
        object-fit: cover;
        transition: transform 0.4s ease;
    }
    .product-card:hover .product-card-img {
        transform: scale(1.06);
    }
    .product-card .overlay {
        position: absolute;
        inset: 0;
        background: linear-gradient(135deg, rgba(0, 0, 0, 0.6) 0%, rgba(0, 0, 0, 0.35) 100%);
        backdrop-filter: blur(2px);
        opacity: 0;
        transition: opacity 0.3s ease;
        z-index: 2;
    }
    .product-card:hover .overlay {
        opacity: 1;
    }
    .btn-card-detail {
        background: linear-gradient(135deg, #e8b535 0%, #f4c842 100%);
        color: #1a1a1a !important;
        border: none;
        font-weight: 700;
        font-size: 0.9rem;
        padding: 0.5rem 1.4rem;
        border-radius: 50px;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.25);
        transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
        transform: translateY(10px) scale(0.95);
        text-decoration: none;
        display: inline-block;
    }
    .product-card:hover .btn-card-detail {
        transform: translateY(0) scale(1);
    }
    .btn-card-detail:hover {
        background: linear-gradient(135deg, #f4c842 0%, #e8b535 100%);
        color: #000 !important;
        transform: translateY(-3px) scale(1.05) !important;
        box-shadow: 0 8px 22px rgba(232, 181, 53, 0.5);
    }

    /* === Online Order & Design Upload Card === */
    .order-online-card {
        background-color: #ffffff;
        border: 1px solid rgba(0, 0, 0, 0.08);
        border-radius: 20px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.04);
    }
    .order-section-title {
        font-size: 1.05rem;
        font-weight: 700;
        color: #1e1b16;
        padding-bottom: 0.65rem;
        border-bottom: 2px solid #e8b535;
        margin-bottom: 1.15rem;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }
    .order-section-title i {
        color: #b8860b;
    }
    .qty-stepper {
        display: inline-flex;
        align-items: center;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        overflow: hidden;
        background: #ffffff;
    }
    .qty-stepper button {
        width: 38px;
        height: 40px;
        border: none;
        background: #faf7f2;
        color: #1e1b16;
        font-weight: 700;
        cursor: pointer;
    }
    .qty-stepper button:hover {
        background: #f3e4b8;
    }
    .qty-stepper input {
        width: 72px;
        height: 40px;
        border: none;
        border-left: 1px solid #e2e8f0;
        border-right: 1px solid #e2e8f0;
        text-align: center;
        font-weight: 700;
    }
    .design-tabs {
        display: grid;
        grid-template-columns: 1fr 1fr;
        background: #faf7f2;
        border: 1px solid #e2d9cb;
        border-radius: 12px;
        padding: 4px;
        gap: 4px;
        margin-bottom: 1rem;
    }
    .design-tab-btn {
        border: none;
        background: transparent;
        border-radius: 9px;
        padding: 0.55rem 0.75rem;
        font-size: 0.88rem;
        font-weight: 600;
        color: #64748b;
        cursor: pointer;
        transition: all 0.2s ease;
    }
    .design-tab-btn.active {
        background: #ffffff;
        color: #9a6b06;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.06);
    }
    .design-upload-zone {
        border: 2px dashed #e2d9cb;
        border-radius: 14px;
        background: #fcfbf8;
        padding: 1.25rem;
        text-align: center;
        transition: border-color 0.2s ease, background-color 0.2s ease;
    }
    .design-upload-zone.is-dragover {
        border-color: #e8b535;
        background: #fffdf5;
    }
    .design-tips-box {
        background: #fff8e6;
        border: 1px solid #f3d88a;
        border-radius: 14px;
        padding: 1rem 1.1rem;
        font-size: 0.84rem;
        color: #5c4810;
    }
    .btn-order-gold {
        background: linear-gradient(135deg, #e8b535 0%, #f4c842 100%);
        color: #1a1a1a !important;
        border: 1px solid #d9a426;
        font-weight: 700;
        border-radius: 12px;
        padding: 0.75rem 1.4rem;
        transition: all 0.2s ease;
    }
    .btn-order-gold:hover {
        background: linear-gradient(135deg, #d9a426 0%, #e8b535 100%);
        transform: translateY(-1px);
    }
    .btn-cart-outline {
        background: #ffffff;
        color: #1e1b16 !important;
        border: 1.5px solid #cbd5e1;
        font-weight: 600;
        border-radius: 12px;
        padding: 0.75rem 1.35rem;
        transition: all 0.2s ease;
    }
    .btn-cart-outline:hover {
        background: #faf7f2;
        border-color: #e8b535;
    }
</style>

<div class="container py-2 py-md-3">
    {{-- Tombol Kembali ke Katalog --}}
    <div class="mt-1 mb-3">
        <a href="{{ route('produk') }}"
           class="btn btn-back-catalog"
           aria-label="Kembali ke halaman katalog produk">
            <i class="bi bi-arrow-left"></i>
            <span>Kembali ke Katalog</span>
        </a>
    </div>

    {{-- Flash Notifications --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show rounded-3 mb-3 d-flex flex-wrap align-items-center justify-content-between gap-2 pe-5" role="alert" data-auto-dismiss="4000">
            <div><i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}</div>
            <a href="{{ route('customer.cart.index') }}" class="btn btn-sm btn-success fw-semibold">
                <i class="bi bi-cart3 me-1"></i>Lihat Keranjang
            </a>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger rounded-3 mb-3" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger rounded-3 mb-3" role="alert">
            <div class="fw-semibold mb-1"><i class="bi bi-exclamation-circle-fill me-1"></i>Mohon periksa form pesanan Anda</div>
            <ul class="mb-0 small">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Main Product Card --}}
    <div class="product-detail-card p-3 p-md-4 p-lg-5">
        <div class="row align-items-center g-4 g-lg-5">
            {{-- Bagian Gambar Showcase --}}
            <div class="col-12 col-lg-5">
                <div class="product-image-showcase">
                    <img src="{{ $detailImageUrl }}" 
                         @if(!empty($produk->foto))
                             srcset="{{ cloudinary_url($produk->foto, 'f_webp,q_auto:eco,w_380,c_limit') }} 380w,
                                     {{ cloudinary_url($produk->foto, 'f_webp,q_auto:eco,w_600,c_limit') }} 600w,
                                     {{ cloudinary_url($produk->foto, 'f_webp,q_auto:eco,w_850,c_limit') }} 850w"
                             sizes="(max-width: 576px) 380px, (max-width: 991px) 600px, 850px"
                         @endif
                         class="product-hero-img" 
                         alt="{{ $produk->nama_produk }}" 
                         width="600"
                         height="400"
                         loading="eager"
                         fetchpriority="high"
                         decoding="async">
                </div>
            </div>

            {{-- Bagian Informasi & Detail Produk --}}
            <div class="col-12 col-lg-7">
                {{-- Kategori Badge --}}
                <div class="mb-2">
                    <span class="badge-category">
                        <i class="bi bi-tag-fill"></i>
                        <span>{{ $produk->kategori?->nama_kategori ?? 'Umum' }}</span>
                    </span>
                </div>

                {{-- Judul Produk --}}
                <h1 class="product-title mb-3">{{ $produk->nama_produk }}</h1>

                {{-- Harga Produk --}}
                <div class="mb-4">
                    @if ($hasFixedPrice)
                        <div class="d-flex align-items-baseline gap-2 flex-wrap">
                            <span class="product-price">Rp {{ number_format($produk->harga, 0, ',', '.') }}</span>
                            <span class="text-muted small">/ {{ $unitLabel }}</span>
                        </div>
                        @if($minOrderQty > 1 || $qtyStep > 1 || $pricingMode === 'area_m2' || $pricingMode === 'sheet_fit')
                            <div class="mt-2 d-flex flex-wrap gap-2">
                                @if($minOrderQty > 1)
                                    <span class="badge bg-warning-subtle text-dark border border-warning-subtle rounded-pill px-2 py-1" style="font-size: 0.74rem;">
                                        Minimal order {{ $minOrderQty }} {{ $unitLabel }}
                                    </span>
                                @endif
                                @if($qtyStep > 1)
                                    <span class="badge bg-light text-dark border rounded-pill px-2 py-1" style="font-size: 0.74rem;">
                                        Kelipatan {{ $qtyStep }} {{ $unitLabel }}
                                    </span>
                                @endif
                                @if($pricingMode === 'area_m2')
                                    <span class="badge bg-light text-dark border rounded-pill px-2 py-1" style="font-size: 0.74rem;">
                                        Minimal hitung luas {{ number_format($minAreaM2, 2, ',', '.') }} m2
                                    </span>
                                @elseif($pricingMode === 'sheet_fit')
                                    <span class="badge bg-light text-dark border rounded-pill px-2 py-1" style="font-size: 0.74rem;">
                                        Area cetak A3+ 31 x 47 cm
                                    </span>
                                @endif
                            </div>
                        @endif
                        @if(!empty($priceTiers))
                            <div class="mt-3 p-3 rounded-3 border" style="background-color: #faf7f2; border-color: #eedfb8 !important;">
                                <div class="small fw-bold mb-2" style="color: #7c5806;">
                                    <i class="bi bi-tags-fill me-1"></i>Harga Grosir Bertingkat
                                </div>
                                <div class="table-responsive">
                                    <table class="table table-sm mb-0 small align-middle">
                                        <thead>
                                            <tr class="text-muted">
                                                <th class="border-0 py-1 ps-0">Jumlah</th>
                                                <th class="border-0 py-1 text-end pe-0">Harga Satuan</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($priceTiers as $tier)
                                                <tr>
                                                    <td class="ps-0 py-1">Mulai {{ number_format($tier['min_qty'], 0, ',', '.') }} {{ $unitLabel }}</td>
                                                    <td class="text-end pe-0 py-1 fw-bold text-danger">Rp {{ number_format($tier['unit_price'], 0, ',', '.') }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        @endif
                        @if($produk->optionGroups->isNotEmpty())
                            <div class="mt-2 d-flex flex-wrap align-items-center gap-1">
                                <span class="small text-muted me-1">Pilihan tersedia</span>
                                @foreach($produk->optionGroups as $optGroup)
                                    <span class="badge bg-light text-dark border rounded-pill" style="font-size: 0.72rem;">{{ $optGroup->name }}</span>
                                @endforeach
                            </div>
                        @endif
                        @if($produk->isProduct() && $produk->stock <= 0)
                            <div class="mt-2">
                                <span class="badge bg-warning-subtle text-dark border border-warning rounded-pill px-2 py-1" style="font-size: 0.76rem;">
                                    <i class="bi bi-box-seam me-1"></i>Stok habis, konfirmasi ketersediaan via WhatsApp
                                </span>
                            </div>
                        @endif
                    @else
                        <div class="d-flex align-items-center">
                            <span class="product-price-custom">
                                <i class="bi bi-chat-quote-fill"></i>
                                <span>Hubungi Kami untuk Estimasi Biaya</span>
                            </span>
                        </div>
                    @endif
                </div>

                {{-- Feature / Trust Strip --}}
                <div class="trust-strip mb-4">
                    <div class="row g-3">
                        <div class="col-12 col-sm-4">
                            <div class="trust-item">
                                <i class="bi bi-patch-check-fill"></i>
                                <div>
                                    <div class="trust-text-title">Kualitas Terjamin</div>
                                    <div class="trust-text-subtitle">Bahan & cetak presisi</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-sm-4">
                            <div class="trust-item">
                                <i class="bi bi-lightning-charge-fill"></i>
                                <div>
                                    <div class="trust-text-title">Pengerjaan Cepat</div>
                                    <div class="trust-text-subtitle">Sesuai tenggat waktu</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-sm-4">
                            <div class="trust-item">
                                <i class="bi bi-headset"></i>
                                <div>
                                    <div class="trust-text-title">Konsultasi Gratis</div>
                                    <div class="trust-text-subtitle">Bantu rekomendasi cetak</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Deskripsi & Spesifikasi --}}
                <div class="mb-4">
                    <h6 class="fw-bold text-dark mb-2.5 d-flex align-items-center gap-2">
                        <i class="bi bi-card-text text-warning fs-5"></i>
                        <span>Deskripsi & Spesifikasi Produk</span>
                    </h6>
                    <ul class="spec-list">
                        @forelse($deskripsiItems as $item)
                            @if(!empty(trim($item)))
                                <li class="spec-item">
                                    <i class="bi bi-check2-circle"></i>
                                    <span>{{ ltrim(trim($item), '-*• ') }}</span>
                                </li>
                            @endif
                        @empty
                            <li class="text-muted fst-italic">Silakan hubungi customer service kami via WhatsApp untuk spesifikasi detail dan varian cetak lainnya.</li>
                        @endforelse
                    </ul>
                </div>

                <hr class="my-4" style="border-color: #f1f5f9;">

                {{-- Tombol Aksi --}}
                <div class="d-flex flex-column flex-sm-row flex-wrap gap-2 gap-sm-3">
                    @if($canOrderOnline)
                        <button type="button"
                                class="btn btn-order-gold flex-grow-1 d-inline-flex align-items-center justify-content-center gap-2"
                                data-bs-toggle="modal"
                                data-bs-target="#orderOnlineModal">
                            <i class="bi bi-bag-plus-fill fs-5"></i>
                            <span>Pesan Online</span>
                        </button>

                        <a href="{{ $finalWaLink }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="btn btn-consult-whatsapp"
                           aria-label="Konsultasi produk {{ $produk->nama_produk }} via WhatsApp">
                            <i class="bi bi-whatsapp fs-5"></i>
                            <span>Konsultasi via WhatsApp</span>
                        </a>
                    @else
                        <a href="{{ $finalWaLink }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="btn btn-order-whatsapp flex-grow-1"
                           aria-label="Konsultasi produk {{ $produk->nama_produk }} via WhatsApp">
                            <i class="bi bi-whatsapp fs-5"></i>
                            <span>Konsultasi via WhatsApp</span>
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Modal Order Online Adaptif --}}
    @if($canOrderOnline)
        <div class="modal fade" id="orderOnlineModal" tabindex="-1" aria-labelledby="orderOnlineModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable {{ $produk->needs_design ? 'modal-xl' : 'modal-md' }}">
                <div class="modal-content rounded-4 border-0 shadow-lg">
                    <div class="modal-header border-bottom px-4 py-3" style="background-color: #faf7f2;">
                        <div class="d-flex align-items-center gap-3 min-w-0">
                            <img src="{{ $produk->foto ? cloudinary_url($produk->foto, 'f_webp,q_auto:eco,w_96,h_96,c_fill') : asset('images/default.png') }}"
                                 alt="{{ $produk->nama_produk }}"
                                 class="rounded-3 border flex-shrink-0"
                                 style="width: 48px; height: 48px; object-fit: cover;">
                            <div class="min-w-0">
                                <h2 class="modal-title h6 fw-bold mb-0 text-truncate" id="orderOnlineModalLabel">
                                    Pesan {{ $produk->nama_produk }}
                                </h2>
                                <div class="small text-muted">
                                    <strong id="orderUnitPriceDisplay" class="text-danger">Rp {{ number_format($produk->harga, 0, ',', '.') }}</strong> / {{ $unitLabel }}
                                </div>
                            </div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>

                    <form method="POST" action="{{ route('customer.cart.add') }}" enctype="multipart/form-data" id="onlineOrderForm" class="d-flex flex-column overflow-hidden">
                        @csrf
                        <input type="hidden" name="produk_id" value="{{ $produk->id }}">
                        @if($produk->needs_design)
                            <input type="hidden" name="design_mode" id="designModeInput" value="{{ $initialDesignMode }}">
                        @else
                            <input type="hidden" name="design_mode" value="none">
                        @endif

                        <div class="modal-body p-4 overflow-auto">
                            @if($errors->any())
                                <div class="alert alert-danger py-2 small mb-3">
                                    <ul class="mb-0 ps-3">
                                        @foreach($errors->all() as $err)
                                            <li>{{ $err }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            <div class="row g-4">
                                {{-- Kolom Kiri (atau Full untuk Produk Tanpa Upload Desain): Opsi, Qty & Catatan --}}
                                <div class="{{ $produk->needs_design ? 'col-12 col-lg-6' : 'col-12' }}">
                                    <div class="order-section-title">
                                        <i class="bi bi-clipboard2-check"></i>
                                        <span>Spesifikasi Pesanan</span>
                                    </div>

                                    <div class="row g-3">
                                        @if($pricingMode === 'area_m2')
                                            <div class="col-12">
                                                <div class="p-3 rounded-3 border" style="background-color: #faf7f2; border-color: #e6d7b2 !important;">
                                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                                        <span class="small fw-semibold">Ukuran Cetak *</span>
                                                        <div class="btn-group btn-group-sm" role="group" aria-label="Satuan Ukuran">
                                                            @php $initDimUnit = old('dimension_unit', 'cm'); @endphp
                                                            <input type="radio" class="btn-check js-order-dim-unit" name="dimension_unit" id="dimUnitCm" value="cm" @checked($initDimUnit === 'cm')>
                                                            <label class="btn btn-outline-secondary" for="dimUnitCm">cm</label>
                                                            <input type="radio" class="btn-check js-order-dim-unit" name="dimension_unit" id="dimUnitM" value="m" @checked($initDimUnit === 'm')>
                                                            <label class="btn btn-outline-secondary" for="dimUnitM">meter</label>
                                                        </div>
                                                    </div>
                                                    <div class="row g-2">
                                                        <div class="col-6">
                                                            <label for="orderWidthInput" class="form-label small mb-1">Panjang (<span class="js-dim-unit-text">{{ $initDimUnit }}</span>)</label>
                                                            <input type="number"
                                                                   id="orderWidthInput"
                                                                   name="width_cm"
                                                                   min="0"
                                                                   step="0.01"
                                                                   data-min-cm="10"
                                                                   data-max-cm="5000"
                                                                   value="{{ old('width_cm', $initDimUnit === 'm' ? 1 : 100) }}"
                                                                   class="form-control js-order-width @error('width_cm') is-invalid @enderror"
                                                                   required>
                                                            @error('width_cm')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                                        </div>
                                                        <div class="col-6">
                                                            <label for="orderHeightInput" class="form-label small mb-1">Lebar (<span class="js-dim-unit-text">{{ $initDimUnit }}</span>)</label>
                                                            <input type="number"
                                                                   id="orderHeightInput"
                                                                   name="height_cm"
                                                                   min="0"
                                                                   step="0.01"
                                                                   data-min-cm="10"
                                                                   data-max-cm="5000"
                                                                   value="{{ old('height_cm', $initDimUnit === 'm' ? 1 : 100) }}"
                                                                   class="form-control js-order-height @error('height_cm') is-invalid @enderror"
                                                                   required>
                                                            @error('height_cm')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                                        </div>
                                                    </div>
                                                    <div class="small text-muted mt-2" id="orderAreaPreview">
                                                        Luas terhitung 1,00 m2 (minimal {{ number_format($minAreaM2, 2, ',', '.') }} m2)
                                                    </div>
                                                </div>
                                            </div>
                                        @elseif($pricingMode === 'sheet_fit')
                                            <div class="col-12">
                                                <div class="p-3 rounded-3 border" style="background-color: #faf7f2; border-color: #e6d7b2 !important;">
                                                    <div class="small fw-semibold mb-2">Ukuran Stiker per Pcs (Area A3+ 31 x 47 cm) *</div>
                                                    <div class="row g-2">
                                                        <div class="col-6">
                                                            <label for="orderWidthInput" class="form-label small mb-1">Lebar (cm)</label>
                                                            <input type="number"
                                                                   id="orderWidthInput"
                                                                   name="width_cm"
                                                                   min="0"
                                                                   step="0.1"
                                                                   data-min-cm="1"
                                                                   data-max-cm="47"
                                                                   value="{{ old('width_cm', 5) }}"
                                                                   class="form-control js-order-width @error('width_cm') is-invalid @enderror"
                                                                   required>
                                                            @error('width_cm')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                                        </div>
                                                        <div class="col-6">
                                                            <label for="orderHeightInput" class="form-label small mb-1">Panjang (cm)</label>
                                                            <input type="number"
                                                                   id="orderHeightInput"
                                                                   name="height_cm"
                                                                   min="0"
                                                                   step="0.1"
                                                                   data-min-cm="1"
                                                                   data-max-cm="47"
                                                                   value="{{ old('height_cm', 5) }}"
                                                                   class="form-control js-order-height @error('height_cm') is-invalid @enderror"
                                                                   required>
                                                            @error('height_cm')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                                        </div>
                                                    </div>
                                                    <div class="small text-muted mt-2" id="orderSheetFitPreview">
                                                        Perkiraan muat per lembar A3+ akan dihitung otomatis
                                                    </div>
                                                </div>
                                            </div>
                                        @elseif($pricingMode === 'pages')
                                            <div class="col-12">
                                                <label for="orderPageCountInput" class="form-label small fw-semibold">Jumlah Halaman *</label>
                                                <input type="number"
                                                       id="orderPageCountInput"
                                                       name="page_count"
                                                       min="0"
                                                       max="2000"
                                                       step="1"
                                                       value="{{ old('page_count', 10) }}"
                                                       class="form-control js-order-pages @error('page_count') is-invalid @enderror"
                                                       required>
                                                <div class="form-text small text-muted">Rentang 1 sampai 2.000 halaman per eksemplar</div>
                                                @error('page_count')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                            </div>
                                        @endif

                                        @foreach($produk->optionGroups as $group)
                                            @php $basis = $group->priceBasis(); @endphp
                                            <div class="col-12">
                                                <label for="optionGroup-{{ $group->id }}" class="form-label small fw-semibold">
                                                    {{ $group->name }} @if($group->is_required)<span class="text-danger">*</span>@endif
                                                </label>
                                                <select id="optionGroup-{{ $group->id }}"
                                                        name="options[{{ $group->id }}]"
                                                        class="form-select js-order-option @error('options.' . $group->id) is-invalid @enderror"
                                                        @if($group->is_required) required @endif>
                                                    @if(!$group->is_required)
                                                        <option value="" data-price-delta="0" data-price-basis="{{ $basis }}">Tanpa Tambahan (Opsional)</option>
                                                    @endif
                                                    @foreach($group->values as $val)
                                                        @php
                                                            $oldOpt = old('options.' . $group->id);
                                                            $isOptSelected = $oldOpt !== null
                                                                ? (string) $oldOpt === (string) $val->id
                                                                : ($group->is_required && $loop->first);
                                                            $basisSuffix = '';
                                                            if ($val->price_delta > 0) {
                                                                $basisSuffix = match ($basis) {
                                                                    'per_measure' => $pricingMode === 'pages' ? ' / halaman' : ($pricingMode === 'area_m2' ? ' / m2' : ''),
                                                                    'per_order' => ' sekali bayar',
                                                                    default => '',
                                                                };
                                                            }
                                                        @endphp
                                                        <option value="{{ $val->id }}"
                                                                data-price-delta="{{ (int) $val->price_delta }}"
                                                                data-price-basis="{{ $basis }}"
                                                                @selected($isOptSelected)>
                                                            {{ $val->label }}{{ $val->price_delta > 0 ? ' (+Rp ' . number_format($val->price_delta, 0, ',', '.') . $basisSuffix . ')' : '' }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                                @error('options.' . $group->id)<div class="invalid-feedback">{{ $message }}</div>@enderror
                                            </div>
                                        @endforeach

                                        <div class="col-12">
                                            <label for="orderQtyInput" class="form-label small fw-semibold">
                                                {{ $pricingMode === 'sheet_fit' ? 'Jumlah Stiker (pcs)' : ($pricingMode === 'pages' ? 'Jumlah Eksemplar' : 'Jumlah') }} *
                                            </label>
                                            <div>
                                                <div class="qty-stepper">
                                                    <button type="button" id="qtyMinusBtn" aria-label="Kurangi jumlah">−</button>
                                                    <input type="number"
                                                           id="orderQtyInput"
                                                           name="quantity"
                                                           min="0"
                                                           max="{{ $maxOrderQty }}"
                                                           data-min-qty="{{ $minOrderQty }}"
                                                           data-qty-step="{{ $qtyStep }}"
                                                           value="{{ $initialQty }}"
                                                           required>
                                                    <button type="button" id="qtyPlusBtn" aria-label="Tambah jumlah">+</button>
                                                </div>
                                                @if($minOrderQty > 1 || $qtyStep > 1)
                                                    <div class="form-text small text-muted mt-1">
                                                        Minimal {{ $minOrderQty }} {{ $unitLabel }}@if($qtyStep > 1), kelipatan {{ $qtyStep }}@endif
                                                    </div>
                                                @endif
                                                @if($produk->isProduct())
                                                    <div class="form-text small text-muted mt-1">
                                                        {{ $pricingMode === 'sheet_fit' ? "Stok bahan tersedia {$produk->stock} lembar" : "Stok tersedia {$produk->stock} {$unitLabel}" }}
                                                    </div>
                                                @endif
                                            </div>
                                            @error('quantity')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                                        </div>

                                        <div class="col-12">
                                            <label for="orderNotesInput" class="form-label small fw-semibold">Catatan Tambahan</label>
                                            <textarea id="orderNotesInput"
                                                      name="notes"
                                                      rows="{{ $produk->needs_design ? 3 : 2 }}"
                                                      maxlength="500"
                                                      class="form-control @error('notes') is-invalid @enderror"
                                                      placeholder="Tulis catatan khusus untuk pesanan ini (opsional)...">{{ old('notes') }}</textarea>
                                            @error('notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                        </div>
                                    </div>
                                </div>

                                {{-- Kolom Kanan: Upload Desain (Hanya jika needs_design = true) --}}
                                @if($produk->needs_design)
                                    <div class="col-12 col-lg-6">
                                        <div class="order-section-title">
                                            <i class="bi bi-cloud-arrow-up"></i>
                                            <span>Upload Desain</span>
                                        </div>

                                        <div class="design-tabs" role="tablist">
                                            <button type="button"
                                                    class="design-tab-btn {{ $initialDesignMode === 'file' ? 'active' : '' }}"
                                                    data-design-tab="file">
                                                <i class="bi bi-upload me-1"></i>Upload File
                                            </button>
                                            <button type="button"
                                                    class="design-tab-btn {{ $initialDesignMode === 'link' ? 'active' : '' }}"
                                                    data-design-tab="link">
                                                <i class="bi bi-link-45deg me-1"></i>Link Desain
                                            </button>
                                        </div>

                                        {{-- Tab 1: Upload File --}}
                                        <div id="designTabFile" class="{{ $initialDesignMode === 'file' ? '' : 'd-none' }}">
                                            @auth
                                                <div class="row g-3 align-items-stretch">
                                                    <div class="col-12 col-sm-6">
                                                        <div class="design-upload-zone h-100 d-flex flex-column justify-content-center align-items-center" id="designDropZone">
                                                            <i class="bi bi-cloud-arrow-up-fill fs-2 mb-2" style="color: #e8b535;"></i>
                                                            <div class="small fw-semibold mb-1">Pilih file desain Anda</div>
                                                            <div class="text-muted mb-2" style="font-size: 0.75rem;" id="selectedDesignFileName">JPG, PNG, WEBP, atau PDF (Maks. 4 MB)</div>
                                                            <label for="designFileInput" class="btn btn-sm btn-order-gold px-3 mb-0" style="cursor: pointer;">
                                                                <i class="bi bi-folder2-open me-1"></i>Pilih File
                                                            </label>
                                                            <input type="file"
                                                                   id="designFileInput"
                                                                   name="design_file"
                                                                   class="d-none @error('design_file') is-invalid @enderror"
                                                                   accept=".jpg,.jpeg,.png,.webp,.pdf">
                                                        </div>
                                                    </div>
                                                    <div class="col-12 col-sm-6">
                                                        <div class="design-tips-box h-100">
                                                            <div class="fw-bold mb-2"><i class="bi bi-lightbulb-fill me-1 text-warning"></i>Tips Upload Desain</div>
                                                            <ul class="ps-3 mb-0 small d-flex flex-column gap-1">
                                                                <li>Pastikan desain sudah siap cetak.</li>
                                                                <li>Resolusi minimal 300 DPI agar tajam.</li>
                                                                <li>Gunakan mode warna CMYK untuk hasil akurat.</li>
                                                                <li>File &gt; 4 MB atau CDR/AI/PSD gunakan tab <strong>Link Desain</strong>.</li>
                                                            </ul>
                                                        </div>
                                                    </div>
                                                </div>
                                                @error('design_file')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
                                            @else
                                                <div class="alert alert-warning mb-0 small">
                                                    <div class="fw-semibold mb-1"><i class="bi bi-shield-lock me-1"></i>Masuk Terlebih Dahulu untuk Upload File</div>
                                                    <p class="mb-2">Pengunjung dapat menambah produk ke keranjang menggunakan tab <strong>Link Desain</strong> (Google Drive / Canva / Figma), atau masuk ke akun terlebih dahulu untuk unggah file langsung.</p>
                                                    <div class="d-flex flex-wrap gap-2">
                                                        <a href="{{ route('login') }}" class="btn btn-sm btn-dark text-warning fw-semibold">Masuk Akun</a>
                                                        <button type="button" class="btn btn-sm btn-outline-dark fw-semibold" id="switchToLinkTabBtn">Gunakan Link Desain</button>
                                                    </div>
                                                </div>
                                            @endauth
                                        </div>

                                        {{-- Tab 2: Link Desain --}}
                                        <div id="designTabLink" class="{{ $initialDesignMode === 'link' ? '' : 'd-none' }}">
                                            <div class="mb-3">
                                                <label for="designLinkInput" class="form-label small fw-semibold">URL Link Desain (Google Drive / Canva / Figma / WeTransfer)</label>
                                                <input type="url"
                                                       id="designLinkInput"
                                                       name="design_link"
                                                       maxlength="500"
                                                       value="{{ old('design_link') }}"
                                                       class="form-control @error('design_link') is-invalid @enderror"
                                                       placeholder="https://drive.google.com/file/d/...">
                                                @error('design_link')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                            </div>
                                            <div class="design-tips-box">
                                                <div class="fw-bold mb-1"><i class="bi bi-info-circle-fill me-1 text-warning"></i>Tips Bagikan Link Desain</div>
                                                <ul class="ps-3 mb-0 small d-flex flex-column gap-1">
                                                    <li>Pastikan akses link diset ke <strong>"Anyone with the link can view"</strong>.</li>
                                                    <li>Cocok untuk file besar (CDR, AI, PSD, RAR/ZIP, atau PDF di atas 4 MB).</li>
                                                    <li>Boleh dikosongkan jika belum ada desain atau ingin konsultasi dulu.</li>
                                                </ul>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <div class="modal-footer border-top px-4 py-3 d-flex flex-column flex-sm-row align-items-stretch align-items-sm-center justify-content-between gap-3" style="background-color: #faf7f2;">
                            <div>
                                <div class="small text-muted">
                                    Total Pesanan (<span id="orderPriceBreakdown">{{ $initialQty }} &times; Rp {{ number_format($produk->harga, 0, ',', '.') }}</span>)
                                    <span id="orderTierBadge" class="badge bg-warning-subtle text-dark border border-warning ms-1 d-none"></span>
                                </div>
                                <div class="small text-muted d-none" id="orderOnceFeeNote"></div>
                                <div class="fs-4 fw-bold text-danger"
                                     id="orderSubtotalDisplay"
                                     data-base-price="{{ (int) $produk->harga }}"
                                     data-pricing-mode="{{ $pricingMode }}"
                                     data-unit-label="{{ $unitLabel }}"
                                     data-min-area="{{ $minAreaM2 }}"
                                     data-price-tiers='@json($priceTiers)'>
                                    Rp {{ number_format((int) $produk->harga * $initialQty, 0, ',', '.') }}
                                </div>
                            </div>
                            <div class="d-flex flex-column flex-sm-row gap-2">
                                <button type="submit" name="action" value="add_to_cart" class="btn btn-cart-outline">
                                    <i class="bi bi-cart-plus me-1"></i>Tambah ke Keranjang
                                </button>
                                <button type="submit" name="action" value="buy_now" class="btn btn-order-gold">
                                    <i class="bi bi-bag-check-fill me-1"></i>Pesan Sekarang
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    {{-- Section Produk Terkait --}}
    @if(isset($relatedProducts) && $relatedProducts->count() > 0)
        <div class="mt-5 pt-3">
            <div class="d-flex justify-content-between align-items-end mb-4">
                <div>
                    <h3 class="fw-bold mb-1" style="color: #0f172a;">Produk Terkait Lainnya</h3>
                    <p class="text-muted small mb-0">Pilihan produk berkualitas lainnya yang mungkin sesuai dengan kebutuhan Anda</p>
                </div>
                <a href="{{ route('produk', ['kategori' => $produk->kategori_id]) }}" 
                   class="btn btn-view-category d-none d-sm-inline-flex"
                   aria-label="Lihat produk lainnya di kategori {{ $produk->kategori?->nama_kategori ?? 'ini' }}">
                    <span>Lihat Kategori</span>
                    <i class="bi bi-arrow-right"></i>
                </a>
            </div>

            <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-4">
                @foreach($relatedProducts as $item)
                    <div class="col">
                        <div class="card product-card h-100 bg-white shadow-sm overflow-hidden">
                            <div class="product-img-wrapper">
                                <img src="{{ $item->foto ? cloudinary_url($item->foto, 'f_webp,q_auto:eco,w_400,h_260,c_fill') : asset('images/default.png') }}" 
                                     class="card-img-top product-card-img" 
                                     alt="{{ $item->nama_produk }}"
                                     width="400"
                                     height="260"
                                     loading="lazy"
                                     decoding="async">
                                
                                <div class="overlay d-flex justify-content-center align-items-center">
                                    <x-product-overlay-button 
                                        :href="route('detail', $item->id)"
                                        label="Lihat Detail"
                                        mobileLabel="Detail"
                                        icon="bi bi-eye"
                                        ariaLabel="Lihat detail {{ $item->nama_produk }}" />
                                </div>
                            </div>

                            <div class="card-body p-3 d-flex flex-column text-center">
                                <span class="badge align-self-center mb-2 px-2.5 py-1" style="background-color: #fff8e6; color: #b8860b; border: 1px solid #f3d88a; font-size: 0.72rem; border-radius: 50px;">
                                    {{ $item->kategori->nama_kategori ?? 'Umum' }}
                                </span>
                                <h5 class="card-title fw-bold text-dark mb-1 h6 text-truncate" title="{{ $item->nama_produk }}">
                                    {{ $item->nama_produk }}
                                </h5>

                                <div class="mt-auto pt-2">
                                    @if(($item->kategori->nama_kategori ?? '') != 'Desain Logo' && $item->harga > 0)
                                        <p class="fw-bold text-danger mb-0" style="font-size: 1rem;">
                                            Rp {{ number_format($item->harga, 0, ',', '.') }}
                                        </p>
                                    @else
                                        <p class="text-success fw-semibold small mb-0">Hubungi Kami</p>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const qtyInput = document.getElementById('orderQtyInput');
        const qtyMinusBtn = document.getElementById('qtyMinusBtn');
        const qtyPlusBtn = document.getElementById('qtyPlusBtn');
        const unitPriceEl = document.getElementById('orderUnitPriceDisplay');
        const breakdownEl = document.getElementById('orderPriceBreakdown');
        const tierBadgeEl = document.getElementById('orderTierBadge');
        const onceFeeEl = document.getElementById('orderOnceFeeNote');
        const subtotalEl = document.getElementById('orderSubtotalDisplay');
        const optionSelects = document.querySelectorAll('.js-order-option');
        const widthInput = document.getElementById('orderWidthInput');
        const heightInput = document.getElementById('orderHeightInput');
        const dimRadios = document.querySelectorAll('.js-order-dim-unit');
        const dimUnitTexts = document.querySelectorAll('.js-dim-unit-text');
        const areaPreviewEl = document.getElementById('orderAreaPreview');
        const sheetFitPreviewEl = document.getElementById('orderSheetFitPreview');
        const pageCountInput = document.getElementById('orderPageCountInput');
        const modeInput = document.getElementById('designModeInput');
        const fileTabEl = document.getElementById('designTabFile');
        const linkTabEl = document.getElementById('designTabLink');
        const tabBtns = document.querySelectorAll('[data-design-tab]');
        const switchToLinkBtn = document.getElementById('switchToLinkTabBtn');
        const fileInput = document.getElementById('designFileInput');
        const fileNameLabel = document.getElementById('selectedDesignFileName');
        const dropZone = document.getElementById('designDropZone');

        let activeDimUnit = (document.querySelector('.js-order-dim-unit:checked') || {}).value || 'cm';

        function parsePriceTiers() {
            if (!subtotalEl || !subtotalEl.dataset.priceTiers) return [];
            try {
                const parsed = JSON.parse(subtotalEl.dataset.priceTiers);
                return Array.isArray(parsed) ? parsed : [];
            } catch (_) {
                return [];
            }
        }

        const priceTiers = parsePriceTiers();

        function resolveTierRate(basePrice, qty) {
            let rate = basePrice;
            let matchedTier = null;
            priceTiers.forEach((tier) => {
                if (qty >= Number(tier.min_qty || 0)) {
                    rate = Number(tier.unit_price || 0);
                    matchedTier = tier;
                }
            });
            return { rate, matchedTier };
        }

        function currentOptionDeltas() {
            let measureDelta = 0;
            let unitDelta = 0;
            let orderDelta = 0;
            optionSelects.forEach((sel) => {
                const selected = sel.options[sel.selectedIndex];
                if (!selected) return;
                const delta = Number(selected.dataset.priceDelta || 0);
                const basis = selected.dataset.priceBasis || 'per_unit';
                if (basis === 'per_measure') {
                    measureDelta += delta;
                } else if (basis === 'per_order') {
                    orderDelta += delta;
                } else {
                    unitDelta += delta;
                }
            });
            return { measureDelta, unitDelta, orderDelta };
        }

        function clampQtyValue(enforceStep) {
            if (!qtyInput) return 1;
            const minQty = Math.max(1, parseInt(qtyInput.dataset.minQty || '1', 10) || 1);
            const step = Math.max(1, parseInt(qtyInput.dataset.qtyStep || '1', 10) || 1);
            const maxQty = Number(qtyInput.max || 10000);
            let qty = parseInt(qtyInput.value || '', 10);
            if (Number.isNaN(qty)) qty = minQty;
            if (enforceStep) {
                if (qty < minQty) qty = minQty;
                if (qty > maxQty) qty = maxQty;
                if (step > 1) {
                    const rem = (qty - minQty) % step;
                    if (rem !== 0) {
                        qty = Math.min(maxQty, qty + (step - rem));
                    }
                }
                qtyInput.value = qty;
            } else {
                qty = Math.max(minQty, Math.min(maxQty, qty));
            }
            return qty;
        }

        function refreshSubtotal(clampInput) {
            if (!qtyInput || !subtotalEl) return;
            const basePrice = Number(subtotalEl.dataset.basePrice || 0);
            const pricingMode = subtotalEl.dataset.pricingMode || 'unit';
            const minArea = Math.max(0.01, Number(subtotalEl.dataset.minArea || 1));
            const unitLabel = subtotalEl.dataset.unitLabel || 'item';
            const qty = clampQtyValue(Boolean(clampInput));
            const deltas = currentOptionDeltas();
            const fmt = new Intl.NumberFormat('id-ID');

            let measure = 1;
            let billableQty = qty;
            let sheetFitError = false;

            if (pricingMode === 'area_m2') {
                const rawW = parseFloat((widthInput && widthInput.value) || '0') || 0;
                const rawH = parseFloat((heightInput && heightInput.value) || '0') || 0;
                const wCm = activeDimUnit === 'm' ? rawW * 100 : rawW;
                const hCm = activeDimUnit === 'm' ? rawH * 100 : rawH;
                const rawM2 = Math.round(((wCm / 100) * (hCm / 100)) * 100) / 100;
                measure = Math.max(minArea, rawM2);
                if (areaPreviewEl) {
                    const rawText = rawM2.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                    const minText = minArea.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                    areaPreviewEl.textContent = rawM2 < minArea
                        ? `Luas terhitung ${rawText} m2 (dikenakan minimal ${minText} m2)`
                        : `Luas terhitung ${rawText} m2`;
                }
            } else if (pricingMode === 'pages') {
                const rawPages = parseInt((pageCountInput && pageCountInput.value) || '1', 10);
                const pages = Number.isNaN(rawPages) ? 1 : Math.max(1, Math.min(2000, rawPages));
                measure = pages;
            } else if (pricingMode === 'sheet_fit') {
                const wCm = parseFloat((widthInput && widthInput.value) || '0') || 0;
                const hCm = parseFloat((heightInput && heightInput.value) || '0') || 0;
                let pcsPerSheet = 0;
                if (wCm >= 1 && wCm <= 47 && hCm >= 1 && hCm <= 47) {
                    const o1 = Math.floor((31.3 / (wCm + 0.3)) + 1e-9) * Math.floor((47.3 / (hCm + 0.3)) + 1e-9);
                    const o2 = Math.floor((31.3 / (hCm + 0.3)) + 1e-9) * Math.floor((47.3 / (wCm + 0.3)) + 1e-9);
                    pcsPerSheet = Math.max(o1, o2);
                }
                if (pcsPerSheet > 0) {
                    billableQty = Math.ceil(qty / pcsPerSheet);
                    if (sheetFitPreviewEl) {
                        sheetFitPreviewEl.classList.remove('text-danger');
                        sheetFitPreviewEl.textContent = `Muat ${pcsPerSheet} pcs per lembar A3+, butuh ${billableQty} lembar A3+`;
                    }
                } else {
                    billableQty = 0;
                    sheetFitError = true;
                    if (sheetFitPreviewEl) {
                        sheetFitPreviewEl.classList.add('text-danger');
                        sheetFitPreviewEl.textContent = 'Ukuran melebihi area cetak A3+ (maksimal 31 x 47 cm)';
                    }
                }
            }

            const tierResult = resolveTierRate(basePrice, Math.max(1, billableQty));
            const baseRate = tierResult.rate;
            const unit = Math.round(measure * (baseRate + deltas.measureDelta)) + deltas.unitDelta;
            const subtotal = sheetFitError ? 0 : (unit * billableQty) + deltas.orderDelta;

            if (unitPriceEl) {
                unitPriceEl.textContent = 'Rp ' + fmt.format(unit);
            }
            if (breakdownEl) {
                const qtyText = pricingMode === 'sheet_fit'
                    ? `${billableQty} lembar`
                    : (pricingMode === 'area_m2' || pricingMode === 'pages' ? `${billableQty} ${unitLabel}` : `${billableQty}`);
                breakdownEl.textContent = `${qtyText} × Rp ${fmt.format(unit)}`;
            }
            if (tierBadgeEl) {
                if (tierResult.matchedTier) {
                    tierBadgeEl.textContent = `Grosir >= ${tierResult.matchedTier.min_qty}`;
                    tierBadgeEl.classList.remove('d-none');
                } else {
                    tierBadgeEl.classList.add('d-none');
                }
            }
            if (onceFeeEl) {
                if (deltas.orderDelta > 0) {
                    onceFeeEl.textContent = `Termasuk biaya sekali bayar +Rp ${fmt.format(deltas.orderDelta)}`;
                    onceFeeEl.classList.remove('d-none');
                } else {
                    onceFeeEl.classList.add('d-none');
                }
            }
            subtotalEl.textContent = 'Rp ' + fmt.format(subtotal);
        }

        optionSelects.forEach((sel) => {
            sel.addEventListener('change', () => refreshSubtotal(false));
        });

        dimRadios.forEach((radio) => {
            radio.addEventListener('change', function () {
                if (!radio.checked || radio.value === activeDimUnit) return;
                const prevUnit = activeDimUnit;
                activeDimUnit = radio.value;
                dimUnitTexts.forEach((el) => { el.textContent = activeDimUnit; });
                [widthInput, heightInput].forEach((inp) => {
                    if (!inp || inp.value === '') return;
                    const val = parseFloat(inp.value);
                    if (Number.isNaN(val)) return;
                    if (prevUnit === 'cm' && activeDimUnit === 'm') {
                        inp.value = Math.round((val / 100) * 100) / 100;
                    } else if (prevUnit === 'm' && activeDimUnit === 'cm') {
                        inp.value = Math.round((val * 100) * 100) / 100;
                    }
                });
                refreshSubtotal(false);
            });
        });

        [widthInput, heightInput, pageCountInput].forEach((inp) => {
            if (!inp) return;
            inp.addEventListener('input', () => refreshSubtotal(false));
            inp.addEventListener('change', () => refreshSubtotal(false));
        });

        if (qtyMinusBtn && qtyInput) {
            qtyMinusBtn.addEventListener('click', function () {
                const minQty = Math.max(1, parseInt(qtyInput.dataset.minQty || '1', 10) || 1);
                const step = Math.max(1, parseInt(qtyInput.dataset.qtyStep || '1', 10) || 1);
                const current = parseInt(qtyInput.value || String(minQty), 10) || minQty;
                qtyInput.value = Math.max(minQty, current - step);
                refreshSubtotal(true);
            });
        }
        if (qtyPlusBtn && qtyInput) {
            qtyPlusBtn.addEventListener('click', function () {
                const minQty = Math.max(1, parseInt(qtyInput.dataset.minQty || '1', 10) || 1);
                const step = Math.max(1, parseInt(qtyInput.dataset.qtyStep || '1', 10) || 1);
                const maxQty = Number(qtyInput.max || 10000);
                const current = parseInt(qtyInput.value || String(minQty), 10) || minQty;
                qtyInput.value = Math.min(maxQty, current + step);
                refreshSubtotal(true);
            });
        }
        if (qtyInput) {
            qtyInput.addEventListener('input', () => refreshSubtotal(false));
            qtyInput.addEventListener('change', () => refreshSubtotal(true));
            qtyInput.addEventListener('blur', () => refreshSubtotal(true));
            refreshSubtotal(false);
        }

        function setDesignTab(mode) {
            if (!modeInput || !fileTabEl || !linkTabEl) return;
            modeInput.value = mode;
            fileTabEl.classList.toggle('d-none', mode !== 'file');
            linkTabEl.classList.toggle('d-none', mode !== 'link');
            tabBtns.forEach((btn) => {
                btn.classList.toggle('active', btn.dataset.designTab === mode);
            });
        }

        tabBtns.forEach((btn) => {
            btn.addEventListener('click', function () {
                setDesignTab(btn.dataset.designTab);
            });
        });

        if (switchToLinkBtn) {
            switchToLinkBtn.addEventListener('click', function () {
                setDesignTab('link');
            });
        }

        if (fileInput && fileNameLabel) {
            fileInput.addEventListener('change', function () {
                if (fileInput.files && fileInput.files.length > 0) {
                    fileNameLabel.textContent = fileInput.files[0].name;
                }
            });
        }

        if (dropZone && fileInput) {
            ['dragenter', 'dragover'].forEach((evt) => {
                dropZone.addEventListener(evt, function (e) {
                    e.preventDefault();
                    dropZone.classList.add('is-dragover');
                });
            });
            ['dragleave', 'drop'].forEach((evt) => {
                dropZone.addEventListener(evt, function (e) {
                    e.preventDefault();
                    dropZone.classList.remove('is-dragover');
                });
            });
            dropZone.addEventListener('drop', function (e) {
                if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length > 0) {
                    fileInput.files = e.dataTransfer.files;
                    if (fileNameLabel) {
                        fileNameLabel.textContent = e.dataTransfer.files[0].name;
                    }
                }
            });
        }

        @if($errors->any())
            document.addEventListener('DOMContentLoaded', function () {
                const orderModalEl = document.getElementById('orderOnlineModal');
                if (orderModalEl && typeof bootstrap !== 'undefined') {
                    bootstrap.Modal.getOrCreateInstance(orderModalEl).show();
                }
            });
        @endif
    })();
</script>
@endpush