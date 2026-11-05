<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Sh3FinanceLedger extends Model
{
    use HasFactory;

    public const SOURCE_LABELS = [
        'membership_deduction' => 'Potongan Saldo Member',
        'membership_forfeit' => 'Hangus Masa Membership',
        'event_payment' => 'Pembayaran Event',
        'sponsor_contribution' => 'Sumbangan Sponsor',
        'merchandise_sale' => 'Penjualan Merchandise',
        'operational_expense' => 'Pengeluaran Operasional',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'recorded_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function sourceLabel(): string
    {
        return self::SOURCE_LABELS[$this->source_type] ?? ucwords(str_replace('_', ' ', $this->source_type ?? 'Lainnya'));
    }
}

