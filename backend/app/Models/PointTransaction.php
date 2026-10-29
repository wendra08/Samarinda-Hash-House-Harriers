<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PointTransaction extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['amount' => 'integer', 'point_rate' => 'integer'];
    }

    public function participant()
    {
        return $this->belongsTo(Participant::class);
    }
}
