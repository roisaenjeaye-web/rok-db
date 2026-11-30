@extends('layouts.dasher')

@section('title', 'Edit Stok KD #' . $kingdom->kd_number . ' - RoK Joki Admin')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="fw-bold text-dark m-0">Edit Stok Kingdom <span class="text-primary">#{{ $kingdom->kd_number }}</span></h4>
        <a href="/stok" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Kembali</a>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header bg-white text-primary py-3"><i class="bi bi-pencil-square me-1"></i> Form Update Stok Farm</div>
                <div class="card-body p-4">
                    <form action="/stok/{{ $kingdom->id }}/update" method="POST">
                        @csrf
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label text-muted small fw-bold">NOMOR KINGDOM (PERMANEN)</label>
                                <input type="text" class="form-control bg-light" value="#{{ $kingdom->kd_number }}" disabled>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label text-muted small fw-bold">⏱️ WAKTU JEDA PANEN (JAM)</label>
                                <div class="input-group">
                                    <input type="number" step="0.5" min="0.5" max="48" class="form-control fw-bold" name="cooldown_hours" value="{{ old('cooldown_hours', $kingdom->cooldown_hours ?? 4.0) }}" required>
                                    <span class="input-group-text">Jam Sekali</span>
                                </div>
                            </div>
                        </div>
                        <div class="row g-3 mb-4">
                            <div class="col-6">
                                <label class="form-label text-muted small fw-bold">🌽 STOK FOOD (M)</label>
                                <input type="number" step="0.1" class="form-control" name="food" value="{{ old('food', $kingdom->food) }}" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label text-muted small fw-bold">🪵 STOK WOOD (M)</label>
                                <input type="number" step="0.1" class="form-control" name="wood" value="{{ old('wood', $kingdom->wood) }}" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label text-muted small fw-bold">🪨 STOK STONE (M)</label>
                                <input type="number" step="0.1" class="form-control" name="stone" value="{{ old('stone', $kingdom->stone) }}" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label text-muted small fw-bold">🪙 STOK GOLD (M)</label>
                                <input type="number" step="0.1" class="form-control" name="gold" value="{{ old('gold', $kingdom->gold) }}" required>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary w-100 fw-bold py-2"><i class="bi bi-save me-2"></i>Simpan Perubahan</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
