<!DOCTYPE html>
<html lang="id" class="dark" data-theme="dark" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#09090b">
    <title>Login Operator — RoK Joki</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link rel="stylesheet" href="/shared/rois-tokens.css?v=20261228v2">
    <link rel="stylesheet" href="/shared/rois-bootstrap-bridge.css?v=20261228v2">
    <link rel="stylesheet" href="/css/rois-design-system.css?v=20261228v2">
    <script>
        (function(){try{var t=localStorage.getItem('rois_theme');t=(t==='light'||t==='dark')?t:'dark';document.documentElement.classList.toggle('dark',t==='dark');document.documentElement.dataset.theme=t;document.documentElement.dataset.bsTheme=t;}catch(e){}})();
    </script>
    <style>
        body {
            background-color: var(--rois-bg);
            background-image: var(--rois-ambient-bg);
            color: var(--rois-text);
            font-family: var(--rois-font-sans);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 20px;
            margin: 0;
        }
        .login-topbar {
            width: 100%;
            max-width: 440px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 18px;
        }
        .login-brand-mini {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            font-weight: 800;
            font-size: 16px;
            letter-spacing: -0.02em;
            color: var(--rois-text);
        }
        .login-card {
            background: var(--rois-surface-1);
            border: 1px solid var(--rois-border-strong);
            border-radius: var(--rois-radius-lg);
            box-shadow: var(--rois-shadow-card), var(--rois-shadow-lg);
            overflow: hidden;
            width: 100%;
            max-width: 440px;
        }
        .login-header {
            padding: 28px 32px 6px;
            text-align: left;
            background: transparent;
            border-bottom: none;
        }
        .login-pill {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 600;
            background: var(--rois-surface-2);
            border: 1px solid var(--rois-border);
            color: var(--rois-text-muted);
            margin-bottom: 12px;
        }
        .brand {
            font-size: 26px;
            font-weight: 800;
            letter-spacing: -0.03em;
            margin-bottom: 4px;
            color: var(--rois-text);
        }
        .brand span { color: var(--rois-accent-2); }
        .login-card .p-4.p-md-5 { padding: 20px 32px 32px !important; }
        .form-label { font-size: 11px !important; font-weight: 700 !important; letter-spacing: 0.06em; text-transform: uppercase; color: var(--rois-text-muted) !important; }
        .form-control {
            border-radius: var(--rois-radius-sm);
            padding: 11px 14px;
            font-size: 14px;
            background: var(--rois-surface-2);
            border-color: var(--rois-border-strong);
            color: var(--rois-text);
        }
        .form-control:focus {
            background: var(--rois-surface-2);
            color: var(--rois-text);
            box-shadow: 0 0 0 3px var(--rois-accent-bg);
            border-color: var(--rois-accent);
        }
        .input-group-text {
            border-radius: var(--rois-radius-sm) 0 0 var(--rois-radius-sm);
            background: var(--rois-surface-2);
            border-color: var(--rois-border-strong);
            color: var(--rois-text-muted);
        }
        .input-group .form-control { border-radius: 0 var(--rois-radius-sm) var(--rois-radius-sm) 0; }
        .btn-primary {
            background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%);
            border: 1px solid rgba(129, 140, 248, 0.45);
            border-radius: var(--rois-radius-sm);
            padding: 12px;
            font-weight: 700;
            box-shadow: var(--rois-accent-glow);
            transition: transform 150ms var(--rois-ease), filter 150ms var(--rois-ease);
        }
        .btn-primary:hover { transform: translateY(-1px); filter: brightness(1.08); }
        .login-footer {
            width: 100%;
            max-width: 440px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-top: 16px;
            font-size: 11.5px;
            color: var(--rois-text-subtle);
            font-family: var(--rois-font-mono);
        }
    </style>
</head>
<body>

<div class="login-topbar">
    <div class="login-brand-mini">
        <span class="rois-global-brand-dot" style="width:28px;height:28px;border-radius:8px;font-size:13px;">◈</span>
        <span>RoK Joki</span>
    </div>
    <button type="button" class="rois-global-theme-btn"
            onclick="(function(){var el=document.documentElement,d=!el.classList.contains('dark'),t=d?'dark':'light';el.classList.toggle('dark',d);el.dataset.theme=t;el.dataset.bsTheme=t;try{localStorage.setItem('rois_theme',t);}catch(e){}})()">◐ Tema</button>
</div>

<div class="login-card">
    <div class="login-header">
        <div class="login-pill"><span class="rois-live-dot" style="color:var(--rois-ok);"></span> Portal Operasional &amp; Farm</div>
        <div class="brand">Masuk ke RoK<span>Joki</span></div>
        <p class="small mb-0" style="color:var(--rois-text-muted);">Catat log panen, stok resource &amp; kelola kingdom dalam satu ruang kerja.</p>
    </div>

    <div class="p-4 p-md-5">
        @if (session('status'))
            <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm small py-2">
                <i class="bi bi-check-circle-fill me-1"></i> {{ session('status') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm small py-2">
                <i class="bi bi-exclamation-triangle-fill me-1"></i>
                <ul class="mb-0 ps-3">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <form method="POST" action="{{ route('login') }}">
            @csrf

            <div class="mb-3">
                <label class="form-label small fw-bold text-muted">EMAIL OPERATOR</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-envelope text-muted"></i></span>
                    <input type="email" name="email" class="form-control" placeholder="nama@email.com" value="{{ old('email') }}" required autofocus autocomplete="email">
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label small fw-bold text-muted">PASSWORD</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-key text-muted"></i></span>
                    <input type="password" name="password" class="form-control" placeholder="••••••••" required autocomplete="current-password">
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center mb-4">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="remember" id="remember" checked>
                    <label class="form-check-label small text-muted" for="remember">
                        Ingat Saya
                    </label>
                </div>
            </div>

            <button type="submit" class="btn btn-primary w-100 shadow-sm mb-3">
                <i class="bi bi-box-arrow-in-right me-1"></i> Masuk Sekarang
            </button>

            <div class="text-center pt-2 border-top">
                <span class="small text-muted">Belum punya akun operator?</span>
                <a href="{{ route('register') }}" class="small fw-bold text-primary text-decoration-none ms-1">
                    Daftar di sini
                </a>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <x-rois.command-palette app="rok-db" />
<div class="login-footer"><span>rok-db &bull; Asia/Jakarta</span><span>ROIS Design System v2</span></div>
</body>
</html>
