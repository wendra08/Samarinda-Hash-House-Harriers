<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use HasFactory;

    protected $guarded = [];
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    public function participant()
    {
        return $this->belongsTo(Participant::class);
    }

    public function paymentable()
    {
        return $this->morphTo();
    }

    public function confirmedBy()
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    /**
     * Scope payments that belong to Major Event registrations.
     */
    public function scopeMajorEvent(Builder $query): Builder
    {
        return $query->where('payment_type', 'event_registration')
            ->where('paymentable_type', EventParticipant::class)
            ->whereExists(function ($sub) {
                $sub->selectRaw('1')
                    ->from('event_participants as ep')
                    ->join('events as ev', 'ev.id', '=', 'ep.event_id')
                    ->join('categories as cat', 'cat.id', '=', 'ev.category_id')
                    ->whereColumn('ep.id', 'payments.paymentable_id')
                    ->whereRaw('LOWER(TRIM(cat.name)) = ?', ['major events']);
            });
    }

    /**
     * Scope regular SH3 payments (excludes Major Event registrations).
     */
    public function scopeRegular(Builder $query): Builder
    {
        return $query->where(function (Builder $q) {
            $q->where('payment_type', '!=', 'event_registration')
                ->orWhere('paymentable_type', '!=', EventParticipant::class)
                ->orWhereNull('paymentable_type')
                ->orWhereNotExists(function ($sub) {
                    $sub->selectRaw('1')
                        ->from('event_participants as ep')
                        ->join('events as ev', 'ev.id', '=', 'ep.event_id')
                        ->join('categories as cat', 'cat.id', '=', 'ev.category_id')
                        ->whereColumn('ep.id', 'payments.paymentable_id')
                        ->whereRaw('LOWER(TRIM(cat.name)) = ?', ['major events']);
                });
        });
    }

    public function isMajorEventPayment(): bool
    {
        if ($this->payment_type !== 'event_registration' || $this->paymentable_type !== EventParticipant::class) {
            return false;
        }

        $ep = $this->paymentable;
        if (! $ep instanceof EventParticipant) {
            return false;
        }

        return (bool) $ep->event()->with('category')->first()?->isMajorEvent();
    }
}
