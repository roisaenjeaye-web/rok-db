<!DOCTYPE html>
<html lang="id" class="dark" data-theme="dark" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#0a0b0e">
    <title>Daftar Operator — RoK Joki</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    @include('partials.rok-studio-head')
    <style>
        body.rok-studio-auth {
            min-height: 100vh;
            margin: 0;
            display: grid;
            grid-template-columns: minmax(0, 1.05fr) minmax(0, 0.95fr);
            background: var(--rs-bg);
            color: var(--rs-ink);
        }
        .rok-auth-stage {
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 36px 44px;
            background: #0a0b0e;
            border-right: 1px solid var(--rs-border);
            isolation: isolate;
        }
        .rok-auth-stage-bg {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            opacity: 0.44;
            z-index: -2;
            pointer-events: none;
        }
        .rok-auth-stage::before {
            content: "";
            position: absolute;
            inset: 0;
            background: radial-gradient(circle at 52% 46%, rgba(10,11,14,0.18), rgba(10,11,14,0.88) 82%);
            z-index: -1;
            pointer-events: none;
        }
        .rok-stage-canvas-box {
            position: relative;
            width: 100%;
            max-width: 420px;
            height: 300px;
            margin: 18px auto;
            border-radius: 20px;
            border: 1px solid rgba(255,255,255,0.09);
            background: radial-gradient(circle at 50% 48%, rgba(88,153,255,0.10), rgba(10,11,14,0.58));
            backdrop-filter: blur(8px);
            overflow: hidden;
        }
        .rok-stage-canvas-box canvas { width: 100%; height: 100%; display: block; cursor: grab; touch-action: none; user-select: none; -webkit-user-select: none; }
        .rok-auth-panel {
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 24px clamp(20px, 5vw, 56px);
            background: var(--rs-bg);
        }
        .rok-auth-card {
            width: 100%;
            max-width: 440px;
            margin: auto;
            padding: 28px 30px;
            border-radius: 18px;
            background: var(--rs-surface-1);
            border: 1px solid var(--rs-border-strong);
            box-shadow: var(--rs-shadow-lg);
        }
        .rok-brand-chip {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-weight: 800;
            font-size: 15px;
            color: #f2f4f8;
            text-decoration: none;
        }
        .rok-brand-mark {
            width: 32px;
            height: 32px;
            border-radius: 9px;
            background: linear-gradient(145deg, #d4a853, #8c6623);
            color: #0a0b0e;
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .rok-auth-label {
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: var(--rs-muted);
            margin-bottom: 5px;
        }
        @media (max-width: 991px) {
            body.rok-studio-auth { grid-template-columns: 1fr; }
            .rok-auth-stage { padding: 20px; border-right: 0; border-bottom: 1px solid var(--rs-border); }
            .rok-stage-canvas-box { height: 160px; margin: 10px auto 4px; }
            .rok-auth-stage-copy { display: none; }
            .rok-auth-card { padding: 22px 18px; margin: 16px auto; }
        }
    </style>
</head>
<body class="rok-studio-auth">
    <section class="rok-auth-stage" aria-label="Visual Studio Pendaftaran Operator">
        <img src="/media/rok-login.jpg" alt="" class="rok-auth-stage-bg" loading="eager">
        <div class="d-flex align-items-center justify-content-between">
            <a href="{{ route('login') }}" class="rok-brand-chip">
                <span class="rok-brand-mark">R</span>
                <span>RoK <span style="color:#d4a853;">Joki</span></span>
            </a>
            <span class="badge rounded-pill" style="background:rgba(88,153,255,0.14);color:#93c5fd;border:1px solid rgba(88,153,255,0.3);font-size:11px;">
                Registrasi Tim
            </span>
        </div>

        <div class="rok-stage-canvas-box" data-3d-scope>
            <canvas id="rokReg3D" data-rois-webgl data-shape="crystal" data-mood="calm" aria-label="Kristal 3D interaktif RoK Studio"></canvas>
            <div class="rs-3d-switcher">
                <button type="button" data-3d-shape="crystal" data-3d-target="rokReg3D" class="is-active">Crystal</button>
                <button type="button" data-3d-shape="toroid" data-3d-target="rokReg3D">Toroid</button>
                <button type="button" data-3d-shape="liquid" data-3d-target="rokReg3D">Liquid</button>
            </div>
        </div>

        <div class="rok-auth-stage-copy" style="max-width:440px;">
            <h1 style="font-size:25px;font-weight:800;letter-spacing:-0.03em;color:#f2f4f8;margin-bottom:8px;">
                Satu Identitas Operator untuk Seluruh Log Panen.
            </h1>
            <p style="font-size:13.5px;color:#9ba5bc;margin:0;line-height:1.55;">
                Nama yang didaftarkan otomatis dipakai untuk mencatat setiap sesi panen dan sinkronisasi rekap harian.
            </p>
        </div>
    </section>

    <main class="rok-auth-panel">
        <div class="d-flex align-items-center justify-content-end mb-2">
            <button type="button" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-2" onclick="roisToggleTheme()" aria-label="Ganti Tema">
                <i class="bi bi-sun-fill" data-theme-icon></i>
                <span>Tema</span>
            </button>
        </div>

        <div class="rok-auth-card">
            <div class="mb-3">
                <div style="font-size:11px;font-weight:700;letter-spacing:0.08em;text-transform:uppercase;color:var(--rs-brass);margin-bottom:5px;">
                    Buat Akun Operator
                </div>
                <h2 style="font-size:22px;font-weight:800;letter-spacing:-0.03em;margin-bottom:4px;">Daftar RoK Joki</h2>
                <p class="small mb-0" style="color:var(--rs-muted);">Lengkapi data akun operator untuk mulai mencatat panen.</p>
            </div>

            @if ($errors->any())
                <div class="alert alert-danger alert-dismissible fade show small py-2 mb-3" role="alert">
                    <div class="fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i> Periksa Input</div>
                    <ul class="mb-0 ps-3">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            @endif

            <form method="POST" action="{{ route('register') }}">
                @csrf

                <div class="mb-3">
                    <label for="regName" class="form-label rok-auth-label">Nama Operator / Username</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-person"></i></span>
                        <input id="regName" type="text" name="name" class="form-control py-2" placeholder="Contoh: Nama Operator" value="{{ old('name') }}" required autofocus autocomplete="name">
                    </div>
                    <div class="form-text" style="font-size:11px;">Dipakai otomatis sebagai nama di log panen harian.</div>
                </div>

                <div class="mb-3">
                    <label for="regEmail" class="form-label rok-auth-label">Email Operator</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                        <input id="regEmail" type="email" name="email" class="form-control py-2" placeholder="nama@email.com" value="{{ old('email') }}" required autocomplete="email">
                    </div>
                </div>

                <div class="mb-3">
                    <label for="regPassword" class="form-label rok-auth-label">Password (Min. 8 Karakter)</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-key"></i></span>
                        <input id="regPassword" type="password" name="password" class="form-control py-2" placeholder="Minimal 8 karakter" required autocomplete="new-password">
                        <button type="button" class="btn btn-outline-secondary px-3" data-toggle-pw="regPassword" aria-label="Tampilkan password">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>

                <div class="mb-4">
                    <label for="regPasswordConf" class="form-label rok-auth-label">Ulangi Password</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-shield-lock"></i></span>
                        <input id="regPasswordConf" type="password" name="password_confirmation" class="form-control py-2" placeholder="Ketik ulang password" required autocomplete="new-password">
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100 py-2 fw-bold mb-3">
                    <i class="bi bi-person-plus-fill me-1"></i> Daftar Sekarang
                </button>

                <div class="text-center pt-3 border-top">
                    <span class="small" style="color:var(--rs-muted);">Sudah punya akun?</span>
                    <a href="{{ route('login') }}" class="small fw-bold text-decoration-none ms-1" style="color:var(--rs-accent);">
                        Masuk di sini
                    </a>
                </div>
            </form>
        </div>

        <div class="d-flex justify-content-between align-items-center mt-3 pt-2" style="font-size:11px;color:var(--rs-subtle);font-family:var(--rs-font-mono);">
            <span>rok-db &bull; Asia/Jakarta</span>
            <span>Architectural Obsidian</span>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
