<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Sh3Expense extends Model
{
    use HasFactory;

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

    public function categoryLabel(): string
    {
        return match ($this->category) {
            'konsumsi' => 'Konsumsi & Minuman',
            'jalur_marking' => 'Jalur & Marking Trail',
            'logistik' => 'Logistik & Perlengkapan',
            'operasional' => 'Operasional Sekretariat',
            'sewa' => 'Sewa Tempat / Kendaraan',
            default => 'Lain-lain',
        };
    }
}

