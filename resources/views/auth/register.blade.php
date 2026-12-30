<!DOCTYPE html>
<html lang="id" class="dark" data-theme="dark" data-bs-theme="dark">
<head>
    @include('partials.rok-shell-head', ['title' => 'Daftar Operator — RoK Joki'])
</head>
<body class="rok-auth-body">
<div class="rok-auth-page">
    <!-- Stage 3D Interaktif + Bespoke Citadel Backdrop -->
    <section class="rok-auth-stage" aria-hidden="true">
        <img src="/img/citadel-backdrop.jpg" alt="" class="rok-auth-backdrop" loading="eager">
        <canvas data-citadel-3d="hero" class="rok-auth-canvas"></canvas>

        <div class="rok-auth-stage-overlay d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-2">
                <span class="rok-brand-mark" style="width: 34px; height: 34px;">
                    @include('partials.rok-icons-svg', ['name' => 'crest', 'class' => 'w-75 h-75'])
                </span>
                <div>
                    <div class="rok-brand-title" style="font-size: 16px;">RoK<span>Joki</span></div>
                    <div class="rok-brand-sub" style="font-size: 9.5px;">Command Citadel</div>
                </div>
            </div>
            <span class="d-flex align-items-center gap-2">
                <span class="rok-hero-stat-pill">
                    <span class="rok-pulse-dot ready"></span>
                    <span>Registrasi Operator</span>
                </span>
                <button type="button" class="btn btn-xs btn-rok-ghost" onclick="(function(){var el=document.documentElement,d=!el.classList.contains('dark'),t=d?'dark':'light';el.classList.toggle('dark',d);el.dataset.theme=t;el.dataset.bsTheme=t;try{localStorage.setItem('rois_theme',t);}catch(e){}})()" aria-label="Ganti Tema">◐ Tema</button>
            </span>
        </div>

        <div class="rok-auth-stage-overlay d-none d-lg-block">
            <h1 class="fw-bold mb-2" style="font-family: var(--font-display); font-size: 30px; line-height: 1.18; max-width: 520px; text-wrap: balance;">
                Bergabung ke tim operasional farm dengan pencatatan yang rapi.
            </h1>
            <p class="text-muted mb-3" style="font-size: 13.5px; max-width: 440px;">
                Nama operator yang kamu daftarkan otomatis terhubung ke log panen, jadwal kingdom, dan rekap kerja harian.
            </p>
        </div>
    </section>

    <!-- Panel Form Registrasi -->
    <main class="rok-auth-panel">
        <div class="rok-auth-card rok-reveal">
            <div class="mb-4">
                <h2 class="fw-bold mb-1" style="font-family: var(--font-display); font-size: 22px;">Daftar Akun Operator</h2>
                <p class="text-muted small mb-0">Buat akun baru untuk mulai mencatat panen farm.</p>
            </div>

            @if ($errors->any())
                <div class="alert alert-danger alert-dismissible fade show py-2 small" role="alert">
                    <div class="d-flex gap-2">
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
                    <label class="form-label" for="regName">Nama Operator / Username</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-person"></i></span>
                        <input id="regName" type="text" name="name" class="form-control" placeholder="Contoh: Therta" value="{{ old('name') }}" required autofocus autocomplete="name">
                    </div>
                    <div class="form-text text-muted" style="font-size: 11px;">Dipakai otomatis sebagai nama pada log panen.</div>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="regEmail">Email Operator</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                        <input id="regEmail" type="email" name="email" class="form-control" placeholder="nama@email.com" value="{{ old('email') }}" required autocomplete="email">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="regPassword">Password (min. 8 karakter)</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-key"></i></span>
                        <input id="regPassword" type="password" name="password" class="form-control" placeholder="Buat password kuat" required autocomplete="new-password">
                        <button class="btn btn-rok-ghost js-toggle-password" type="button" data-target="regPassword" aria-label="Tampilkan atau sembunyikan password">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label" for="regPasswordConf">Ulangi Password</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-shield-lock"></i></span>
                        <input id="regPasswordConf" type="password" name="password_confirmation" class="form-control" placeholder="Ulangi password" required autocomplete="new-password">
                    </div>
                </div>

                <button type="submit" class="btn btn-rok-primary w-100 py-2 mb-3">
                    <i class="bi bi-person-plus-fill"></i>
                    <span>Daftar Sekarang</span>
                </button>

                <div class="text-center pt-3 border-top">
                    <span class="small text-muted">Sudah punya akun?</span>
                    <a href="{{ route('login') }}" class="small fw-semibold text-primary text-decoration-none ms-1">
                        Masuk di sini
                    </a>
                </div>
            </form>
        </div>
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="/js/rok-citadel-3d.js?v={{ @filemtime(public_path('js/rok-citadel-3d.js')) ?: 1 }}"></script>
<script src="/js/rok-ux.js?v={{ @filemtime(public_path('js/rok-ux.js')) ?: 1 }}"></script>
<x-rois.command-palette app="rok-db" />
</body>
</html>
