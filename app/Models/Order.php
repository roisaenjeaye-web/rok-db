<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $buyer_name
 * @property int $kd_number
 * @property string $rss_type
 * @property array<string, float|int>|null $rss_breakdown
 * @property float|string $amount_requested
 * @property float|string $amount_to_send
 * @property int $tax_percentage
 * @property float|string $total_price
 * @property string $status
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 */
class Order extends Model
{
    /** @use HasFactory<Factory<static>> */
    use HasFactory;

    protected $fillable = [
        'buyer_name', 'kd_number', 'rss_type', 'rss_breakdown',
        'amount_requested', 'amount_to_send',
        'tax_percentage', 'total_price', 'status',
    ];

    protected $casts = [
        'rss_breakdown' => 'array',
    ];
}
