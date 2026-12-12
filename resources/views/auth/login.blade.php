<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - Oscar Multimedia</title>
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
        .login-card {
            width: 100%;
            max-width: 460px;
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

    <div class="card login-card p-3 p-sm-4">
        <div class="card-body">
            <div class="text-center mb-4">
                <a href="{{ route('home') }}" class="d-inline-block">
                    <img src="{{ asset('logo_oscar_old.png') }}" alt="Oscar Multimedia Logo" style="width: 150px;">
                </a>
                <h1 class="h5 fw-bold mt-3 mb-1" style="color: #1e1b16;">Masuk ke Akun Anda</h1>
                <p class="text-muted small mb-0">Masuk untuk melanjutkan checkout dan memantau status pesanan Anda.</p>
            </div>

            @if(session('status'))
                <div class="alert alert-success small py-2 mb-3">{{ session('status') }}</div>
            @endif

            <form method="POST" action="{{ route('login') }}">
                @csrf
                <div class="mb-3">
                    <label for="email" class="form-label small fw-semibold">Email</label>
                    <input id="email" type="email"
                        class="form-control @error('email') is-invalid @enderror"
                        name="email" value="{{ old('email') }}" required autofocus autocomplete="email"
                        placeholder="nama@email.com">
                    @error('email')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label small fw-semibold">Kata Sandi</label>
                    <div class="position-relative auth-password-wrap">
                        <input id="password" type="password"
                            class="form-control @error('password') is-invalid @enderror"
                            name="password" required autocomplete="current-password"
                            placeholder="Masukkan kata sandi">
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

                <div class="d-grid mt-4">
                    <button type="submit" class="btn btn-oscar-gold py-2">
                        <i class="bi bi-box-arrow-in-right me-1"></i> Masuk
                    </button>
                </div>
            </form>

            <hr class="my-4" style="border-color: #ece7dd;">

            <div class="text-center small text-muted">
                Belum punya akun?
                <a href="{{ route('register') }}" class="auth-link-gold">
                    Daftar sekarang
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
    </script>
</body>
</html>
