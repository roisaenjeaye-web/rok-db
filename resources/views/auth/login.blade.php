<!DOCTYPE html>
<html lang="id" class="dark" data-theme="dark" data-bs-theme="dark">
<head>
    @include('partials.rok-shell-head', ['title' => 'Login Operator — RoK Joki'])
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
                    <span>Sistem Operasional Aktif</span>
                </span>
                <button type="button" class="btn btn-xs btn-rok-ghost" onclick="(function(){var el=document.documentElement,d=!el.classList.contains('dark'),t=d?'dark':'light';el.classList.toggle('dark',d);el.dataset.theme=t;el.dataset.bsTheme=t;try{localStorage.setItem('rois_theme',t);}catch(e){}})()" aria-label="Ganti Tema">◐ Tema</button>
            </span>
        </div>

        <div class="rok-auth-stage-overlay d-none d-lg-block">
            <h1 class="fw-bold mb-2" style="font-family: var(--font-display); font-size: 30px; line-height: 1.18; max-width: 520px; text-wrap: balance;">
                Pusat kendali panen, stok RSS, dan audit operator dalam satu layar.
            </h1>
            <p class="text-muted mb-3" style="font-size: 13.5px; max-width: 440px;">
                Timer cooldown real-time, bot pengingat WhatsApp otomatis, kalkulator pajak Trading Post, dan rekap gaji transparan.
            </p>
            <div class="d-flex flex-wrap gap-2">
                <span class="rok-chip gold"><i class="bi bi-lightning-charge-fill"></i> Panen Serentak</span>
                <span class="rok-chip ready"><i class="bi bi-robot"></i> Auto Bot WA</span>
                <span class="rok-chip cool"><i class="bi bi-shield-check"></i> Audit Anti-Kecurangan</span>
            </div>
        </div>
    </section>

    <!-- Panel Form Login -->
    <main class="rok-auth-panel">
        <div class="rok-auth-card rok-reveal">
            <div class="mb-4">
                <h2 class="fw-bold mb-1" style="font-family: var(--font-display); font-size: 22px;">Masuk Operator</h2>
                <p class="text-muted small mb-0">Masuk untuk mencatat log panen dan mengelola kingdom aktif.</p>
            </div>

            @if (session('status'))
                <div class="alert alert-success alert-dismissible fade show py-2 small" role="alert">
                    <i class="bi bi-check-circle-fill me-1"></i> {{ session('status') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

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

            <form method="POST" action="{{ route('login') }}">
                @csrf

                <div class="mb-3">
                    <label class="form-label" for="loginEmail">Email Operator</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                        <input id="loginEmail" type="email" name="email" class="form-control" placeholder="nama@email.com" value="{{ old('email') }}" required autofocus autocomplete="email">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="loginPassword">Password</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-key"></i></span>
                        <input id="loginPassword" type="password" name="password" class="form-control" placeholder="Masukkan password" required autocomplete="current-password">
                        <button class="btn btn-rok-ghost js-toggle-password" type="button" data-target="loginPassword" aria-label="Tampilkan atau sembunyikan password">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div class="form-check m-0">
                        <input class="form-check-input" type="checkbox" name="remember" id="remember" checked>
                        <label class="form-check-label small text-muted" for="remember">Ingat Saya</label>
                    </div>
                </div>

                <button type="submit" class="btn btn-rok-primary w-100 py-2 mb-3">
                    <i class="bi bi-box-arrow-in-right"></i>
                    <span>Masuk Sekarang</span>
                </button>

                <div class="text-center pt-3 border-top">
                    <span class="small text-muted">Belum punya akun operator?</span>
                    <a href="{{ route('register') }}" class="small fw-semibold text-primary text-decoration-none ms-1">
                        Daftar di sini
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
