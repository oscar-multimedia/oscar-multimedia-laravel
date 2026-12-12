@php
    $bankAccounts = $kontak ? $kontak->bankAccountsList() : [];
    $hasQris = !empty($kontak?->qris_image_path);
    $amountToShow = $targetAmount ?? 0;
@endphp

<div class="rounded-4 border overflow-hidden shadow-sm" style="background: linear-gradient(135deg, #fffdf8 0%, #f8f2e4 100%); border-color: #e6dac3 !important;">
    {{-- Header Branding + Live Nominal --}}
    <div class="px-3 px-sm-4 py-3 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2" style="background-color: #ffffff; border-color: #ece4d4 !important;">
        <div class="d-flex align-items-center gap-2">
            <span class="rounded-2 d-inline-flex align-items-center justify-content-center fw-bold" style="width: 34px; height: 34px; background-color: #1e1b16; color: #e8b535; font-size: 0.85rem;">OM</span>
            <div>
                <div class="fw-bold small" style="color: #1e1b16;">Oscar Multimedia</div>
                <div class="text-muted" style="font-size: 0.72rem;">Computer, Desain, Digital Printing</div>
            </div>
        </div>
        @if($amountToShow > 0)
            <div class="text-sm-end">
                <div class="text-muted" style="font-size: 0.72rem;">Nominal yang perlu dibayar</div>
                <div class="fw-bold text-danger fs-6" id="paymentCardTargetAmount">
                    Rp {{ number_format($amountToShow, 0, ',', '.') }}
                </div>
            </div>
        @endif
    </div>

    <div class="p-3 p-sm-4">
        @if(empty($bankAccounts) && !$hasQris)
            <div class="small text-muted bg-white border rounded-3 p-3">
                Informasi rekening bank dan QRIS belum diatur admin. Anda dapat memilih "Upload bukti nanti" atau konfirmasi via WhatsApp setelah membuat pesanan.
            </div>
        @else
            <div class="row g-3 align-items-stretch">
                {{-- Kolom Kiri: Kartu Rekening Bank (Gaya Kartu Biru BCA / Ungu Bank Jateng) --}}
                @if(!empty($bankAccounts))
                    <div class="col-12 {{ $hasQris ? 'col-md-6' : '' }} d-flex flex-column gap-3">
                        @foreach($bankAccounts as $bank)
                            @php
                                $bankLower = strtolower($bank['bank_name']);
                                $cardBg = match (true) {
                                    str_contains($bankLower, 'bca') => 'linear-gradient(135deg, #0d4b94 0%, #1762b8 100%)',
                                    str_contains($bankLower, 'jateng') => 'linear-gradient(135deg, #2d2c7a 0%, #4340a8 100%)',
                                    str_contains($bankLower, 'bri') => 'linear-gradient(135deg, #0b4a8b 0%, #1463b5 100%)',
                                    str_contains($bankLower, 'mandiri') => 'linear-gradient(135deg, #0f376b 0%, #195199 100%)',
                                    str_contains($bankLower, 'bni') => 'linear-gradient(135deg, #0e5960 0%, #167a83 100%)',
                                    default => 'linear-gradient(135deg, #26231f 0%, #3d3832 100%)',
                                };
                            @endphp
                            <div class="rounded-3 p-3 text-white shadow-sm d-flex flex-column justify-content-between flex-fill" style="background: {{ $cardBg }}; min-height: 126px;">
                                <div class="d-flex justify-content-between align-items-center mb-2 gap-2">
                                    <div class="d-flex align-items-center gap-2">
                                        @if(str_contains($bankLower, 'bca'))
                                            {{-- Logo Emblem BCA --}}
                                            <svg width="34" height="34" viewBox="0 0 40 40" fill="none" aria-hidden="true" class="flex-shrink-0">
                                                <rect x="1.5" y="1.5" width="37" height="37" rx="9" stroke="#FFFFFF" stroke-width="2" fill="rgba(255,255,255,0.12)"/>
                                                <path d="M20 9.5C17.8 12.2 17.5 16.5 20 20.5C22.5 16.5 22.2 12.2 20 9.5Z" fill="#FFFFFF"/>
                                                <path d="M11 16C13.8 16.2 17 18.2 18.8 21.8C15 22.2 11.6 20 11 16Z" fill="#FFFFFF"/>
                                                <path d="M29 16C26.2 16.2 23 18.2 21.2 21.8C25 22.2 28.4 20 29 16Z" fill="#FFFFFF"/>
                                                <path d="M12.5 25.5C15.5 23.6 18.3 23.8 20 26.2C21.7 23.8 24.5 23.6 27.5 25.5C25.5 28.5 22.8 29.5 20 28.2C17.2 29.5 14.5 28.5 12.5 25.5Z" fill="#FFFFFF"/>
                                            </svg>
                                            <span class="fw-bolder fst-italic fs-4 lh-1" style="letter-spacing: 0.02em;">{{ $bank['bank_name'] }}</span>
                                        @elseif(str_contains($bankLower, 'jateng'))
                                            {{-- Logo Emblem Bank Jateng --}}
                                            <svg width="34" height="34" viewBox="0 0 40 40" fill="none" aria-hidden="true" class="flex-shrink-0">
                                                <path d="M10 31L18 19L22 22L13 33Z" fill="#E53935"/>
                                                <path d="M19 17L16 6L21 15Z" fill="#FBC02D"/>
                                                <path d="M21 16L25 6L23 17Z" fill="#FFFFFF"/>
                                                <path d="M23 18L33 11L25 20Z" fill="#FBC02D"/>
                                                <path d="M16 17L8 12L17 20Z" fill="#FFFFFF"/>
                                                <circle cx="20" cy="18" r="2.6" fill="#FBC02D"/>
                                            </svg>
                                            <div>
                                                <span class="fw-bold fs-5 lh-1 d-block">{{ $bank['bank_name'] }}</span>
                                                <span class="d-block mt-1 rounded-pill" style="height: 2px; width: 100%; background: linear-gradient(90deg, #fbc02d, rgba(251,192,45,0.2));"></span>
                                            </div>
                                        @else
                                            <span class="rounded-2 d-inline-flex align-items-center justify-content-center" style="width: 32px; height: 32px; background-color: rgba(255,255,255,0.16);">
                                                <i class="bi bi-bank fs-6"></i>
                                            </span>
                                            <span class="fw-bold fs-5 lh-1">{{ $bank['bank_name'] }}</span>
                                        @endif
                                    </div>
                                    <span class="badge rounded-pill" style="background-color: rgba(255,255,255,0.18); font-size: 0.68rem;">Transfer Bank</span>
                                </div>

                                <div class="d-flex align-items-center justify-content-between gap-2 my-1">
                                    <span class="fs-5 fw-bold font-monospace" style="letter-spacing: 0.05em;">{{ $bank['account_number'] }}</span>
                                    <button type="button"
                                            class="btn btn-sm btn-light fw-semibold py-1 px-2 js-copy-account-btn"
                                            data-copy-text="{{ $bank['account_number'] }}"
                                            data-bank-label="{{ $bank['bank_name'] }} ({{ $bank['account_number'] }})"
                                            style="font-size: 0.75rem;">
                                        <i class="bi bi-clipboard me-1"></i>Salin
                                    </button>
                                </div>

                                <div class="mt-2 pt-2" style="border-top: 1px solid rgba(255,255,255,0.18); font-size: 0.8rem;">
                                    <span class="opacity-90">{{ $bank['account_holder'] ? 'a.n. ' . $bank['account_holder'] : 'Rekening Resmi' }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                {{-- Kolom Kanan: Kartu QRIS Standar Nasional --}}
                @if($hasQris)
                    <div class="col-12 {{ !empty($bankAccounts) ? 'col-md-6' : '' }}">
                        <div class="bg-white border rounded-3 p-3 h-100 d-flex flex-column justify-content-between text-center shadow-sm" style="border-color: #e6dac3 !important;">
                            <div>
                                <div class="d-flex justify-content-between align-items-center pb-2 mb-2 border-bottom">
                                    <span class="fw-bold small" style="color: #1e1b16;">QRIS</span>
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle" style="font-size: 0.68rem;">Satu QRIS Untuk Semua</span>
                                </div>
                                <a href="#qrisZoomModal" data-bs-toggle="modal" class="d-inline-block text-decoration-none js-select-pay-method" data-method="qris" title="Klik untuk memperbesar QRIS">
                                    <img src="{{ cloudinary_url($kontak->qris_image_path, 'f_webp,q_auto:eco,w_320,c_limit') }}"
                                         alt="QRIS Oscar Multimedia"
                                         class="img-fluid rounded-2 border p-1 bg-white"
                                         style="max-height: 175px; object-fit: contain;">
                                </a>
                                <div class="text-muted mt-2" style="font-size: 0.72rem;">
                                    Mendukung GoPay, OVO, DANA, ShopeePay &amp; seluruh Mobile Banking
                                </div>
                            </div>

                            <div class="d-flex gap-2 mt-3">
                                <button type="button" class="btn btn-sm btn-outline-secondary flex-grow-1 js-select-pay-method" data-method="qris" data-bs-toggle="modal" data-bs-target="#qrisZoomModal">
                                    <i class="bi bi-zoom-in me-1"></i>Perbesar
                                </button>
                                <a href="{{ cloudinary_url($kontak->qris_image_path) }}" target="_blank" rel="noopener noreferrer"
                                   class="btn btn-sm btn-outline-dark flex-grow-1 js-select-pay-method" data-method="qris">
                                    <i class="bi bi-download me-1"></i>Download QRIS
                                </a>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        @endif
    </div>
</div>

@if($hasQris)
    <div class="modal fade" id="qrisZoomModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content rounded-4 border-0 shadow-lg">
                <div class="modal-header border-bottom py-2 px-3">
                    <h3 class="modal-title h6 fw-bold mb-0">Scan QRIS Oscar Multimedia</h3>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body text-center p-3">
                    <img src="{{ cloudinary_url($kontak->qris_image_path, 'f_webp,q_auto:eco,w_600,c_limit') }}"
                         alt="QRIS Oscar Multimedia"
                         class="img-fluid rounded-3 border">
                    <div class="small text-muted mt-2">Screenshot atau scan langsung dari aplikasi e-wallet / m-banking Anda.</div>
                </div>
            </div>
        </div>
    </div>
@endif

@once
    @push('scripts')
    <script>
        (function () {
            function selectMethod(method, suggestedNote) {
                const methodSelect = document.getElementById('payment_method');
                const notesInput = document.getElementById('payment_notes');
                const uploadLater = document.getElementById('uploadLaterCheck');
                if (uploadLater && uploadLater.checked) {
                    uploadLater.checked = false;
                    uploadLater.dispatchEvent(new Event('change'));
                }
                if (methodSelect && method) {
                    methodSelect.value = method;
                    methodSelect.dispatchEvent(new Event('admin:sync-select'));
                }
                if (notesInput && suggestedNote && notesInput.value.trim() === '') {
                    notesInput.value = suggestedNote;
                }
            }

            document.querySelectorAll('.js-copy-account-btn').forEach((btn) => {
                btn.addEventListener('click', async function () {
                    const text = btn.dataset.copyText || '';
                    if (!text) return;
                    const defaultHtml = btn.innerHTML;
                    try {
                        await navigator.clipboard.writeText(text);
                    } catch (_) {
                        const ta = document.createElement('textarea');
                        ta.value = text;
                        ta.style.position = 'fixed';
                        ta.style.opacity = '0';
                        document.body.appendChild(ta);
                        ta.select();
                        document.execCommand('copy');
                        document.body.removeChild(ta);
                    }
                    btn.innerHTML = '<i class="bi bi-check2 me-1 text-success"></i>Tersalin';
                    setTimeout(() => { btn.innerHTML = defaultHtml; }, 1800);
                    selectMethod('transfer', btn.dataset.bankLabel ? 'Transfer ke ' + btn.dataset.bankLabel : '');
                });
            });

            document.querySelectorAll('.js-select-pay-method').forEach((el) => {
                el.addEventListener('click', function () {
                    selectMethod(el.dataset.method || '', el.dataset.note || '');
                });
            });
        })();
    </script>
    @endpush
@endonce
