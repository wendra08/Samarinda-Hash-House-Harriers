<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Sh3FinanceLedger extends Model
{
    use HasFactory;

    public const SCOPE_REGULAR = 'regular';

    public const SCOPE_MAJOR_EVENT = 'major_event';

    public const SOURCE_LABELS = [
        'membership_deduction' => 'Pemasukkan Mingguan Membership',
        'event_payment' => 'Pemasukkan Mingguan Member',
        'sponsor_contribution' => 'Sumbangan Sponsor',
        'merchandise_sale' => 'Penjualan Merchandise',
        'operational_expense' => 'Pengeluaran Operasional',
    ];

    public const MAJOR_SOURCE_LABELS = [
        'event_payment' => 'Pemasukkan Tiket Major Event',
        'sponsor_contribution' => 'Kontribusi Sponsor Major Event',
        'operational_expense' => 'Pengeluaran Major Event',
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

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class, 'event_id');
    }

    public function scopeRegular($query)
    {
        return $query->where('scope', self::SCOPE_REGULAR);
    }

    public function scopeMajorEvent($query)
    {
        return $query->where('scope', self::SCOPE_MAJOR_EVENT);
    }

    public function isCash(): bool
    {
        return strtolower((string) $this->payment_method) === 'cash';
    }

    public function paymentChannelLabel(): string
    {
        return $this->isCash() ? 'Tunai' : 'Non-Tunai';
    }

    public function paymentMethodLabel(): string
    {
        return match (strtolower((string) $this->payment_method)) {
            'cash' => 'Tunai (Cash)',
            'qris' => 'Non-Tunai (QRIS)',
            'wallet' => 'Non-Tunai (E-Wallet)',
            'transfer' => 'Non-Tunai (Transfer)',
            'points' => 'Poin',
            default => $this->type === 'OUT' ? '-' : 'Non-Tunai',
        };
    }

    public function sourceLabel(): string
    {
        if ($this->scope === self::SCOPE_MAJOR_EVENT && isset(self::MAJOR_SOURCE_LABELS[$this->source_type])) {
            return self::MAJOR_SOURCE_LABELS[$this->source_type];
        }

        return self::SOURCE_LABELS[$this->source_type] ?? ucwords(str_replace('_', ' ', $this->source_type ?? 'Lainnya'));
    }
}

