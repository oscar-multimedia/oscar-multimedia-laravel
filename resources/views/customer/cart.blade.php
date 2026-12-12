@extends('layouts.guest')

@section('title', 'Keranjang Belanja - Oscar Multimedia')

@section('content')
<div class="container py-4">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1" style="color: #1e1b16;">
                <i class="bi bi-cart3 me-2" style="color: #d9a426;"></i>Keranjang Belanja
            </h1>
            <p class="text-muted small mb-0">Periksa kembali item, jumlah, dan lampiran desain Anda sebelum checkout.</p>
        </div>
        <a href="{{ route('produk') }}" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
            <i class="bi bi-arrow-left me-1"></i>Lanjut Belanja
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success rounded-3 mb-3">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger rounded-3 mb-3">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger rounded-3 mb-3">{{ $errors->first() }}</div>
    @endif

    @if(empty($cartItems))
        <div class="card border rounded-4 shadow-sm text-center py-5 px-3">
            <div class="card-body">
                <i class="bi bi-cart-x display-4 text-muted d-block mb-3"></i>
                <h2 class="h5 fw-bold mb-2">Keranjang Belanja Masih Kosong</h2>
                <p class="text-muted small mb-4">Pilih produk atau jasa cetak dari katalog untuk mulai memesan secara online.</p>
                <a href="{{ route('produk') }}" class="btn fw-bold px-4 rounded-pill" style="background-color: #e8b535; color: #1e1b16;">
                    <i class="bi bi-grid me-1"></i>Lihat Katalog Produk
                </a>
            </div>
        </div>
    @else
        <div class="row g-4">
            <div class="col-12 col-lg-8">
                <div class="d-flex flex-column gap-3">
                    @foreach($cartItems as $item)
                        @php $produk = $item['produk']; @endphp
                        <div class="card border rounded-4 shadow-sm">
                            <div class="card-body p-3 p-md-4">
                                <div class="d-flex flex-column flex-sm-row gap-3">
                                    <div class="flex-shrink-0">
                                        @if($produk && $produk->foto)
                                            <img src="{{ cloudinary_url($produk->foto, 'f_webp,q_auto:eco,w_160,h_160,c_fill') }}"
                                                 alt="{{ $item['product_name'] }}"
                                                 class="rounded-3 border"
                                                 style="width: 84px; height: 84px; object-fit: cover;">
                                        @else
                                            <div class="rounded-3 border bg-light d-flex align-items-center justify-content-center" style="width: 84px; height: 84px;">
                                                <i class="bi bi-image text-muted fs-4"></i>
                                            </div>
                                        @endif
                                    </div>

                                    <div class="flex-grow-1 min-w-0">
                                        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                                            <div>
                                                <h2 class="h6 fw-bold mb-1">
                                                    @if($produk)
                                                        <a href="{{ route('detail', $produk) }}" class="text-decoration-none text-dark">{{ $item['product_name'] }}</a>
                                                    @else
                                                        {{ $item['product_name'] }}
                                                    @endif
                                                </h2>
                                                <div class="small text-muted">
                                                    Harga satuan: <strong class="text-dark">Rp {{ number_format($item['unit_price'], 0, ',', '.') }}</strong>
                                                </div>
                                                @if(!empty($item['selected_options']))
                                                    <div class="small text-muted mt-1">
                                                        {{ \App\Models\OrderItem::formatOptionsList($item['selected_options']) }}
                                                    </div>
                                                @endif
                                            </div>
                                            <div class="text-sm-end">
                                                <div class="fw-bold text-danger">Rp {{ number_format($item['subtotal'], 0, ',', '.') }}</div>
                                                @if(!$item['is_available'])
                                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle mt-1">Stok / Produk tidak tersedia</span>
                                                @endif
                                            </div>
                                        </div>

                                        @if($item['notes'])
                                            <div class="small bg-light rounded-2 px-2 py-1 mt-2 text-muted">
                                                <strong>Catatan:</strong> {{ $item['notes'] }}
                                            </div>
                                        @endif

                                        <div class="d-flex flex-wrap gap-2 mt-2">
                                            @if($item['design_file_path'])
                                                <a href="{{ cloudinary_url($item['design_file_path']) }}" target="_blank" rel="noopener noreferrer"
                                                   class="badge bg-warning-subtle text-dark border border-warning text-decoration-none py-1 px-2">
                                                    <i class="bi bi-file-earmark-check me-1"></i>File Desain Terlampir
                                                </a>
                                            @endif
                                            @if($item['design_link'])
                                                <a href="{{ $item['design_link'] }}" target="_blank" rel="noopener noreferrer"
                                                   class="badge bg-light text-dark border text-decoration-none py-1 px-2">
                                                    <i class="bi bi-link-45deg me-1"></i>Link Desain
                                                </a>
                                            @endif
                                        </div>

                                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3 pt-2 border-top">
                                            <form method="POST" action="{{ route('customer.cart.update', $item['key']) }}" class="d-flex align-items-center gap-2">
                                                @csrf
                                                @method('PATCH')
                                                <label class="small text-muted mb-0" for="qty-{{ $item['key'] }}">Qty:</label>
                                                <input type="number"
                                                       id="qty-{{ $item['key'] }}"
                                                       name="quantity"
                                                       min="1"
                                                       max="{{ $produk && $produk->isProduct() ? max(1, (int) $produk->stock) : 10000 }}"
                                                       value="{{ $item['quantity'] }}"
                                                       class="form-control form-control-sm text-center"
                                                       style="width: 78px;">
                                                <button type="submit" class="btn btn-sm btn-outline-secondary">Update</button>
                                            </form>

                                            <form method="POST" action="{{ route('customer.cart.remove', $item['key']) }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger">
                                                    <i class="bi bi-trash me-1"></i>Hapus
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="col-12 col-lg-4">
                <div class="card border rounded-4 shadow-sm position-sticky" style="top: 84px;">
                    <div class="card-body p-4">
                        <h2 class="h6 fw-bold mb-3">Ringkasan Keranjang</h2>

                        <div class="d-flex justify-content-between small text-muted mb-2">
                            <span>Total Item</span>
                            <span>{{ $totalQty }} pcs</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center pt-2 border-top mb-3">
                            <span class="fw-semibold">Subtotal</span>
                            <span class="fs-5 fw-bold text-danger">Rp {{ number_format($subtotal, 0, ',', '.') }}</span>
                        </div>

                        <div class="d-grid gap-2">
                            <a href="{{ route('customer.checkout') }}"
                               class="btn fw-bold py-2 rounded-3"
                               style="background-color: #e8b535; color: #1e1b16;">
                                <i class="bi bi-bag-check-fill me-1"></i>Lanjut ke Checkout
                            </a>
                        </div>

                        @guest
                            <div class="small text-muted mt-3 mb-0 p-2 rounded-3 bg-light border">
                                <i class="bi bi-info-circle me-1 text-warning"></i>
                                Anda akan diminta masuk / mendaftar sebelum menyelesaikan pesanan — isi keranjang tetap tersimpan.
                            </div>
                        @endguest
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
