<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Operator — RoK Joki</title>

    <script>
        (function () {
            try {
                var savedTheme = localStorage.getItem('rok_theme') || 'light';
                var resolved = savedTheme === 'auto'
                    ? (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light')
                    : savedTheme;
                document.documentElement.setAttribute('data-bs-theme', resolved);
            } catch (e) {}
        })();
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="/css/dasher-theme.css">
    <link rel="stylesheet" href="/css/rok-dasher.css">
</head>
<body class="bg-body-tertiary">
    <main class="d-flex flex-column justify-content-center min-vh-100 py-5">
        <section class="container">
            <div class="row justify-content-center mb-4">
                <div class="col-12 col-sm-10 col-md-7 col-lg-5 col-xl-4 text-center">
                    <a href="{{ url('/') }}" class="d-inline-flex align-items-center justify-content-center gap-2 text-decoration-none mb-3">
                        <span class="d-inline-flex align-items-center justify-content-center rounded-3 bg-primary text-white shadow-sm" style="width: 42px; height: 42px;">
                            <i class="bi bi-shield-shaded fs-4"></i>
                        </span>
                        <span class="fs-3 fw-bolder tracking-tight text-body">RoK<span class="text-primary">Joki</span></span>
                    </a>
                    <h1 class="h4 fw-bold mb-1">Daftar Akun Operator</h1>
                    <p class="text-secondary small mb-0">
                        Sudah punya akun?
                        <a href="{{ route('login') }}" class="text-primary fw-semibold text-decoration-none">Masuk di sini</a>
                    </p>
                </div>
            </div>

            <div class="row justify-content-center">
                <div class="col-12 col-sm-10 col-md-7 col-lg-5 col-xl-4">
                    <div class="card card-lg border-0 shadow-sm rounded-4">
                        <div class="card-body p-4 p-md-5">
                            @if ($errors->any())
                                <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm small py-2 mb-4" role="alert">
                                    <div class="d-flex align-items-start gap-2">
                                        <i class="bi bi-exclamation-triangle-fill mt-1"></i>
                                        <ul class="mb-0 ps-3">
                                            @foreach ($errors->all() as $error)
                                                <li>{{ $error }}</li>
                                            @endforeach
                                        </ul>
                                    </div>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                                </div>
                            @endif

                            <form method="POST" action="{{ route('register') }}">
                                @csrf

                                <div class="mb-3">
                                    <label for="regNameInput" class="form-label fw-semibold small">
                                        Nama Operator / Username <span class="text-danger">*</span>
                                    </label>
                                    <input
                                        type="text"
                                        name="name"
                                        id="regNameInput"
                                        class="form-control"
                                        placeholder="Contoh: Rois / Nama Operator"
                                        value="{{ old('name') }}"
                                        required
                                        autofocus
                                        autocomplete="name"
                                    >
                                    <div class="form-text small">Nama ini otomatis dipakai untuk catatan log panen.</div>
                                </div>

                                <div class="mb-3">
                                    <label for="regEmailInput" class="form-label fw-semibold small">
                                        Email Operator <span class="text-danger">*</span>
                                    </label>
                                    <input
                                        type="email"
                                        name="email"
                                        id="regEmailInput"
                                        class="form-control"
                                        placeholder="nama@email.com"
                                        value="{{ old('email') }}"
                                        required
                                        autocomplete="email"
                                    >
                                </div>

                                <div class="mb-3">
                                    <label for="regPasswordInput" class="form-label fw-semibold small">
                                        Password (Minimal 8 Karakter) <span class="text-danger">*</span>
                                    </label>
                                    <div class="position-relative">
                                        <input
                                            type="password"
                                            name="password"
                                            id="regPasswordInput"
                                            class="form-control pe-5"
                                            placeholder="Minimal 8 karakter"
                                            required
                                            autocomplete="new-password"
                                        >
                                        <button
                                            type="button"
                                            class="btn btn-link text-secondary position-absolute top-50 end-0 translate-middle-y px-3 text-decoration-none passwordToggler"
                                            data-target="#regPasswordInput"
                                            aria-label="Tampilkan password"
                                        >
                                            <i class="bi bi-eye-slash"></i>
                                        </button>
                                    </div>
                                </div>

                                <div class="mb-4">
                                    <label for="regPasswordConfirmInput" class="form-label fw-semibold small">
                                        Ulangi Password <span class="text-danger">*</span>
                                    </label>
                                    <div class="position-relative">
                                        <input
                                            type="password"
                                            name="password_confirmation"
                                            id="regPasswordConfirmInput"
                                            class="form-control pe-5"
                                            placeholder="Ketik ulang password"
                                            required
                                            autocomplete="new-password"
                                        >
                                        <button
                                            type="button"
                                            class="btn btn-link text-secondary position-absolute top-50 end-0 translate-middle-y px-3 text-decoration-none passwordToggler"
                                            data-target="#regPasswordConfirmInput"
                                            aria-label="Tampilkan konfirmasi password"
                                        >
                                            <i class="bi bi-eye-slash"></i>
                                        </button>
                                    </div>
                                </div>

                                <div class="d-grid">
                                    <button type="submit" class="btn btn-primary fw-semibold py-2 shadow-sm">
                                        <i class="bi bi-person-plus-fill me-1"></i> Daftar Sekarang
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <p class="text-center text-secondary small mt-4 mb-0">
                        Panel Manajemen Jadwal Panen & Stok RSS &mdash; RoK Joki
                    </p>
                </div>
            </div>
        </section>

        <!-- Theme Switcher -->
        <div class="position-fixed end-0 bottom-0 p-3 z-3">
            <div class="dropdown">
                <button
                    class="btn btn-body bg-body border shadow-sm rounded-circle d-flex align-items-center justify-content-center"
                    style="width: 42px; height: 42px;"
                    type="button"
                    data-bs-toggle="dropdown"
                    aria-expanded="false"
                    aria-label="Ganti tema tampilan"
                >
                    <i class="bi bi-sun-fill theme-icon-active"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                    <li>
                        <button type="button" class="dropdown-item d-flex align-items-center gap-2" data-bs-theme-value="light">
                            <i class="bi bi-sun-fill theme-icon"></i>
                            <span>Terang</span>
                        </button>
                    </li>
                    <li>
                        <button type="button" class="dropdown-item d-flex align-items-center gap-2" data-bs-theme-value="dark">
                            <i class="bi bi-moon-stars-fill theme-icon"></i>
                            <span>Gelap</span>
                        </button>
                    </li>
                    <li>
                        <button type="button" class="dropdown-item d-flex align-items-center gap-2" data-bs-theme-value="auto">
                            <i class="bi bi-circle-half theme-icon"></i>
                            <span>Otomatis</span>
                        </button>
                    </li>
                </ul>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/js/dasher-theme.js"></script>
    <script>
        document.querySelectorAll('.passwordToggler').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var input = document.querySelector(btn.getAttribute('data-target'));
                var icon = btn.querySelector('i');
                if (!input) return;
                var show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                if (icon) {
                    icon.classList.toggle('bi-eye-slash', !show);
                    icon.classList.toggle('bi-eye', show);
                }
            });
        });
    </script>
</body>
</html>
