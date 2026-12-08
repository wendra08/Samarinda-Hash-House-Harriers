<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EventParticipant extends Model
{
    use HasFactory;

    protected $guarded = [];
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'wallet_deducted' => 'integer',
            'discount_amount' => 'integer',
            'is_attended' => 'boolean',
            'is_membership_free' => 'boolean',
            'check_in_at' => 'datetime',
            'check_out_at' => 'datetime',
        ];
    }

    public function event()
    {
        return $this->belongsTo(Event::class);
    }

    public function participant()
    {
        return $this->belongsTo(Participant::class);
    }

    public function payment()
    {
        return $this->belongsTo(Payment::class);
    }

    public function attendance()
    {
        return $this->hasOne(Attendance::class);
    }

    public function markAsPaid(): void
    {
        $this->update(['payment_status' => 'confirmed']);

        if (empty($this->qr_code)) {
            app(\App\Services\QRCodeService::class)->generate($this);
        }
    }

    public function markAsRejected(): void
    {
        $this->update(['payment_status' => 'rejected']);
    }

    protected static function booted(): void
    {
        static::saved(function (EventParticipant $eventParticipant) {
            if ($eventParticipant->payment_status === 'confirmed' && $eventParticipant->participant) {
                app(\App\Services\ParticipantCodeService::class)->graduateIfEligible($eventParticipant->participant);
            }
        });

        static::deleted(function (EventParticipant $eventParticipant) {
            if ($eventParticipant->participant) {
                app(\App\Services\ParticipantCodeService::class)->graduateIfEligible($eventParticipant->participant);
            }
        });
    }
}
