<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SponsorContribution extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['points' => 'integer', 'point_rate' => 'integer', 'voided_at' => 'datetime'];
    }

    public function sponsor()
    {
        return $this->belongsTo(Sponsor::class);
    }

    public function participant()
    {
        return $this->belongsTo(Participant::class);
    }

    public function event()
    {
        return $this->belongsTo(Event::class);
    }
}
