<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SponsorApplication extends Model
{
    protected $guarded = [];

    protected $hidden = ['proof', 'request_key'];

    protected function casts(): array
    {
        return ['proposed_value' => 'integer', 'verified_value' => 'integer', 'reviewed_at' => 'datetime', 'sponsor_reviewed_at' => 'datetime'];
    }

    public function participant()
    {
        return $this->belongsTo(Participant::class);
    }

    public function event()
    {
        return $this->belongsTo(Event::class);
    }

    public function sponsor()
    {
        return $this->belongsTo(Sponsor::class);
    }

    public function contribution()
    {
        return $this->belongsTo(SponsorContribution::class, 'sponsor_contribution_id');
    }
    public function sponsorReviewer() { return $this->belongsTo(User::class,'sponsor_reviewed_by'); }
    public function financeReviewer() { return $this->belongsTo(User::class,'reviewed_by'); }
}
