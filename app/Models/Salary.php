<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $worker_name
 * @property string|float $amount
 * @property string|null $notes
 * @property CarbonInterface|null $date
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 */
class Salary extends Model
{
    /** @use HasFactory<Factory<static>> */
    use HasFactory;

    protected $fillable = [
        'worker_name',
        'amount',
        'notes',
        'date',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'date' => 'date',
    ];
}
