<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Sh3Expense extends Model
{
    use HasFactory;

    public const SCOPE_REGULAR = 'regular';

    public const SCOPE_MAJOR_EVENT = 'major_event';

    public const CATEGORIES = [
        'operasional' => 'Operasional & Kesekretariatan',
        'konsumsi' => 'Konsumsi & On-On',
        'jalur_marking' => 'Pemasangan Kertas & Rute Trail',
        'logistik' => 'Logistik & Perlengkapan',
        'medis_p3k' => 'P3K & Tim Medis',
        'merchandise' => 'Produksi Merchandise',
        'hadiah_doorprize' => 'Hadiah & Doorprize Event',
        'sewa' => 'Sewa Tempat / Kendaraan',
        'lainnya' => 'Lain-lain',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'expense_date' => 'date',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function scopeRegular($query)
    {
        return $query->where('scope', self::SCOPE_REGULAR);
    }

    public function scopeMajorEvent($query)
    {
        return $query->where('scope', self::SCOPE_MAJOR_EVENT);
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? 'Lain-lain';
    }
}
