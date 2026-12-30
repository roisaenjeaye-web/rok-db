<!DOCTYPE html>
<html lang="id" data-app="rok-db" class="dark" data-theme="dark" data-bs-theme="dark">
<head>
    @include('partials.rok-shell-head', ['title' => 'Panduan Operasional — RoK Joki'])
</head>
<body class="rois-theme-app rois-has-ecobar rois-shell-body" data-app="rok-db">
<a href="#rois-main-content" class="rois-skip-link">Lewati ke konten utama</a>

@include('partials.rok-sidebar', ['activeNav' => 'help', 'pageTitle' => 'Panduan Operasional'])

<main class="content" id="rois-main-content">
    <section class="rok-hero rok-reveal">
        <img src="/img/citadel-backdrop.jpg" alt="" class="rok-hero-bg-art" loading="eager">
        <div>
            <h1 class="rok-hero-title">Panduan Operasional RoK Joki</h1>
            <p class="rok-hero-sub">Alur kerja harian operator untuk stok, kalkulator pajak 19%, akun farm, dan jadwal panen.</p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <a href="/stok" class="btn btn-sm btn-rok-primary px-3">
                <i class="bi bi-boxes"></i> Buka Stok Kingdom
            </a>
        </div>
    </section>

    <div class="row g-3 rok-reveal rok-reveal-d1">
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header"><i class="bi bi-list-check text-primary me-2"></i>Alur Kerja Cepat</div>
                <div class="card-body small">
                    <ol class="mb-0 ps-3 d-grid gap-2">
                        <li><strong>Stok Kingdom:</strong> Cek ketersediaan Food, Wood, Stone, dan Gold per kingdom sebelum menerima order baru.</li>
                        <li><strong>Kalkulator Joki:</strong> Hitung otomatis jumlah RSS yang wajib dikirim dengan pajak 19% (<code>dibutuhkan ÷ 0.81</code>).</li>
                        <li><strong>Riwayat Order:</strong> Pantau order <em>pending</em> dan tandai <em>selesai</em> setelah RSS terkirim.</li>
                        <li><strong>Akun &amp; Farm:</strong> Kelola data akun, status keamanan, dan pencatatan farm karakter.</li>
                        <li><strong>Jadwal Panen:</strong> Klik tanda selesai panen per KD agar cooldown 4 jam (atau kustom) berjalan akurat.</li>
                    </ol>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-header"><i class="bi bi-keyboard text-primary me-2"></i>Tips &amp; Pintasan</div>
                <div class="card-body small">
                    <ul class="mb-0 ps-3 d-grid gap-2">
                        <li>Tekan <code>Ctrl+K</code> untuk mencari cepat antar menu operasional RoK Joki.</li>
                        <li>Gunakan tombol toggle di pojok kiri atas untuk membuka/menutup sidebar.</li>
                        <li>Di HP, gunakan menu kiri atas untuk membuka sidebar dengan cepat.</li>
                        <li>Gunakan tombol <strong>Ganti Tema</strong> di bawah sidebar untuk beralih Dark / Light Mode.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</main>

@include('partials.rok-shell-scripts')
</body>
</html>
