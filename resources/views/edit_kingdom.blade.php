<!DOCTYPE html>
<html lang="id" data-app="rok-db" class="dark" data-theme="dark" data-bs-theme="dark">
<head>
    @include('partials.rok-shell-head', ['title' => 'Edit Stok KD #' . $kingdom->kd_number . ' — RoK Joki'])
</head>
<body class="rois-theme-app rois-has-ecobar rois-shell-body" data-app="rok-db">
<a href="#rois-main-content" class="rois-skip-link">Lewati ke konten utama</a>

@include('partials.rok-sidebar', ['activeNav' => 'stok', 'pageTitle' => 'Edit Stok Kingdom'])

<main class="content" id="rois-main-content">
    <section class="rok-hero rok-reveal">
        <div>
            <h1 class="rok-hero-title">Edit Stok Kingdom <span class="text-primary">#{{ $kingdom->kd_number }}</span></h1>
            <p class="rok-hero-sub">Perbarui jumlah RSS dan siklus jeda panen standar kingdom ini.</p>
        </div>
        <a href="/stok" class="btn btn-sm btn-rok-ghost">
            <i class="bi bi-arrow-left"></i> Kembali ke Stok
        </a>
    </section>

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show py-2 small" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            <strong>Terjadi kesalahan input:</strong>
            <ul class="mb-0 mt-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="row justify-content-center rok-reveal rok-reveal-d1">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header"><i class="bi bi-pencil-square text-primary me-1"></i> Form Update Stok Farm</div>
                <div class="card-body p-4">
                    <form action="/stok/{{ $kingdom->id }}/update" method="POST">
                        @csrf
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Nomor Kingdom (Permanen)</label>
                                <input type="text" class="form-control rok-mono" value="#{{ $kingdom->kd_number }}" disabled>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Waktu Jeda Panen (Jam)</label>
                                <div class="input-group">
                                    <input type="number" step="0.5" min="0.5" max="48" class="form-control fw-bold rok-mono" name="cooldown_hours" value="{{ old('cooldown_hours', $kingdom->cooldown_hours ?? 4.0) }}" required>
                                    <span class="input-group-text">Jam Sekali</span>
                                </div>
                            </div>
                        </div>
                        <div class="row g-3 mb-4">
                            <div class="col-6">
                                <label class="form-label d-flex align-items-center gap-1">@include('partials.rok-icons-svg', ['name' => 'food']) Food (M)</label>
                                <input type="number" step="0.1" class="form-control rok-mono" name="food" value="{{ old('food', $kingdom->food) }}" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label d-flex align-items-center gap-1">@include('partials.rok-icons-svg', ['name' => 'wood']) Wood (M)</label>
                                <input type="number" step="0.1" class="form-control rok-mono" name="wood" value="{{ old('wood', $kingdom->wood) }}" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label d-flex align-items-center gap-1">@include('partials.rok-icons-svg', ['name' => 'stone']) Stone (M)</label>
                                <input type="number" step="0.1" class="form-control rok-mono" name="stone" value="{{ old('stone', $kingdom->stone) }}" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label d-flex align-items-center gap-1">@include('partials.rok-icons-svg', ['name' => 'gold']) Gold (M)</label>
                                <input type="number" step="0.1" class="form-control rok-mono" name="gold" value="{{ old('gold', $kingdom->gold) }}" required>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-rok-primary w-100 py-2">
                            <i class="bi bi-save"></i> Simpan Perubahan
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>

@include('partials.rok-shell-scripts')
</body>
</html>
