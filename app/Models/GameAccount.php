<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GameAccount extends Model
{
    use HasFactory;

    public const STATUS_LABELS = [
        'aman' => 'Aman',
        'captcha' => 'Verifikasi / CAPTCHA',
        'banned' => 'Banned Sementara',
        'maintenance' => 'Bermasalah',
    ];

    protected $fillable = ['email', 'password', 'notes', 'status', 'status_note'];

    public function statusMeta(): array
    {
        return match ($this->status ?: 'aman') {
            'captcha' => ['label' => 'CAPTCHA', 'badge' => 'bg-warning text-dark', 'icon' => 'bi-shield-exclamation'],
            'banned' => ['label' => 'Banned', 'badge' => 'bg-danger text-white', 'icon' => 'bi-slash-circle'],
            'maintenance' => ['label' => 'Bermasalah', 'badge' => 'bg-secondary text-white', 'icon' => 'bi-tools'],
            default => ['label' => 'Aman', 'badge' => 'bg-success-subtle text-success border border-success-subtle', 'icon' => 'bi-check-circle'],
        };
    }

    // Relasi: 1 Akun Game memiliki Banyak Karakter
    public function characters()
    {
        return $this->hasMany(Character::class);
    }
}