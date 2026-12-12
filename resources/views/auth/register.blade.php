<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun - Oscar Multimedia</title>
    <link rel="stylesheet" href="{{ asset('css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/bootstrap-icons.min.css') }}">
    <style>
        body {
            min-height: 100vh;
            min-height: 100dvh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(180deg, #faf7f2 0%, #f1ede4 100%);
            padding: 1.25rem;
        }
        .auth-link-gold {
            color: #9a6b06;
            font-weight: 600;
            text-decoration: none;
            transition: color 0.15s ease;
        }
        .auth-link-gold:hover {
            color: #6f4c03;
            text-decoration: underline;
        }
        .auth-link-muted {
            color: #6c757d;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            transition: color 0.15s ease;
        }
        .auth-link-muted i {
            transition: transform 0.15s ease;
        }
        .auth-link-muted:hover {
            color: #1e1b16;
        }
        .auth-link-muted:hover i {
            transform: translateX(-3px);
        }
        .auth-password-wrap .form-control {
            padding-right: 2.75rem;
        }
        .auth-password-wrap .form-control.is-invalid {
            padding-right: 4.5rem;
            background-position: right 2.5rem center;
        }
        .btn-toggle-password {
            position: absolute;
            top: 50%;
            right: 0.45rem;
            transform: translateY(-50%);
            border: 0;
            background: transparent;
            color: #6e665e;
            padding: 0.25rem 0.45rem;
            border-radius: 6px;
            line-height: 1;
            transition: color 0.15s ease, background-color 0.15s ease;
        }
        .btn-toggle-password:hover {
            color: #1e1b16;
            background-color: #f3efe6;
        }
        .register-card {
            width: 100%;
            max-width: 480px;
            border: 1px solid #e2d9cb;
            border-radius: 16px;
            box-shadow: 0 12px 32px rgba(30, 27, 22, 0.08);
            background: #ffffff;
        }
        .btn-oscar-gold {
            background-color: #e8b535;
            border-color: #d9a426;
            color: #1e1b16;
            font-weight: 700;
        }
        .btn-oscar-gold:hover {
            background-color: #d9a426;
            border-color: #c4921e;
            color: #1e1b16;
        }
    </style>
</head>
<body>

    <div class="card register-card p-3 p-sm-4">
        <div class="card-body">
            <div class="text-center mb-4">
                <a href="{{ route('home') }}" class="d-inline-block">
                    <img src="{{ asset('logo_oscar_old.png') }}" alt="Oscar Multimedia Logo" style="width: 150px;">
                </a>
                <h1 class="h5 fw-bold mt-3 mb-1" style="color: #1e1b16;">Daftar Akun Pelanggan</h1>
                <p class="text-muted small mb-0">Buat akun untuk checkout lebih cepat dan pantau riwayat pesanan Anda.</p>
            </div>

            <form method="POST" action="{{ route('register') }}">
                @csrf

                <div class="mb-3">
                    <label for="name" class="form-label small fw-semibold">Nama Lengkap *</label>
                    <input id="name" type="text"
                        class="form-control @error('name') is-invalid @enderror"
                        name="name" value="{{ old('name') }}" required autofocus autocomplete="name"
                        minlength="2" maxlength="100" placeholder="Nama lengkap / instansi">
                    @error('name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label small fw-semibold">Email *</label>
                    <input id="email" type="email"
                        class="form-control @error('email') is-invalid @enderror"
                        name="email" value="{{ old('email') }}" required autocomplete="email"
                        placeholder="nama@email.com (untuk nota & notifikasi)">
                    @error('email')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="phone" class="form-label small fw-semibold">No. WhatsApp / HP *</label>
                    <input id="phone" type="tel"
                        class="form-control @error('phone') is-invalid @enderror"
                        name="phone" value="{{ old('phone') }}" required
                        inputmode="numeric" data-digits-only maxlength="15"
                        placeholder="Contoh: 081234567890">
                    <div class="form-text" style="font-size: 0.75rem;">Hanya angka 8–15 digit, digunakan untuk konfirmasi pesanan via WhatsApp.</div>
                    @error('phone')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label small fw-semibold">Kata Sandi *</label>
                    <div class="position-relative auth-password-wrap">
                        <input id="password" type="password"
                            class="form-control @error('password') is-invalid @enderror"
                            name="password" required autocomplete="new-password"
                            placeholder="Minimal 8 karakter">
                        <button type="button"
                            class="btn-toggle-password"
                            data-toggle-password="password"
                            aria-label="Tampilkan kata sandi"
                            aria-pressed="false">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                    @error('password')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="password_confirmation" class="form-label small fw-semibold">Konfirmasi Kata Sandi *</label>
                    <div class="position-relative auth-password-wrap">
                        <input id="password_confirmation" type="password"
                            class="form-control"
                            name="password_confirmation" required autocomplete="new-password"
                            placeholder="Ulangi kata sandi">
                        <button type="button"
                            class="btn-toggle-password"
                            data-toggle-password="password_confirmation"
                            aria-label="Tampilkan konfirmasi kata sandi"
                            aria-pressed="false">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>

                <div class="d-grid mt-4">
                    <button type="submit" class="btn btn-oscar-gold py-2">
                        <i class="bi bi-person-plus me-1"></i> Daftar Sekarang
                    </button>
                </div>
            </form>

            <hr class="my-4" style="border-color: #ece7dd;">

            <div class="text-center small text-muted">
                Sudah punya akun?
                <a href="{{ route('login') }}" class="auth-link-gold">
                    Masuk di sini
                </a>
            </div>
            <div class="text-center mt-2">
                <a href="{{ route('home') }}" class="small auth-link-muted">
                    <i class="bi bi-arrow-left"></i>Kembali ke Beranda
                </a>
            </div>
        </div>
    </div>

    <script src="{{ asset('js/bootstrap.bundle.min.js') }}"></script>
    <script>
        document.addEventListener('click', function (e) {
            const btn = e.target.closest('[data-toggle-password]');
            if (!btn) return;
            const input = document.getElementById(btn.dataset.togglePassword);
            if (!input) return;
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.setAttribute('aria-pressed', show ? 'true' : 'false');
            btn.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
            const icon = btn.querySelector('i');
            if (icon) {
                icon.className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
            }
        });

        document.addEventListener('input', function (e) {
            const target = e.target;
            if (!(target instanceof HTMLInputElement) || !target.hasAttribute('data-digits-only')) return;
            const cleaned = target.value.replace(/\D+/g, '');
            if (target.value !== cleaned) target.value = cleaned;
            target.setCustomValidity(
                cleaned.length > 0 && (cleaned.length < 8 || cleaned.length > 15)
                    ? 'No. WhatsApp / HP harus berupa angka saja (8–15 digit).'
                    : ''
            );
        });
    </script>
</body>
</html>
