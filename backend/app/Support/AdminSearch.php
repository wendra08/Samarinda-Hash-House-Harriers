<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;

class AdminSearch
{
    /** Search only explicitly listed public admin fields, with grouped ORs. */
    public static function apply(Builder $query, ?string $term = null): Builder
    {
        $term ??= request()->query('search', '');
        if (!is_string($term) || trim($term) === '') return $query;
        $pattern = '%'.addcslashes(mb_substr(trim($term), 0, 100), '\\%_').'%';
        $fields = match (class_basename($query->getModel())) {
            'User' => ['name', 'username', 'email', 'role'],
            'Participant' => ['name', 'hash_id', 'email', 'contact_email', 'phone'],
            'Event' => ['title', 'location', 'address'],
            'Category' => ['name', 'slug'],
            'MembershipPlan' => ['name', 'key', 'description'],
            'Sponsor' => ['name', 'contact_person', 'tier'],
            'SponsorApplication' => ['sponsor_name', 'participant.name', 'participant.hash_id', 'event.title'],
            'SponsorContribution' => ['reference', 'description', 'sponsor.name', 'participant.name', 'participant.hash_id', 'event.title'],
            'Merchandise' => ['name', 'status'],
            'Gallery', 'GalleryAlbum' => ['title', 'event.title'],
            'OrganizationMember' => ['name', 'position', 'role_description'],
            'MembershipHistory' => ['participant.name', 'participant.hash_id', 'plan.name', 'status'],
            'Payment' => ['invoice_number', 'participant.name', 'participant.hash_id', 'payment_type', 'status'],
            'EventParticipant' => ['participant.name', 'participant.hash_id', 'event.title', 'payment.invoice_number'],
            'Attendance' => ['eventParticipant.participant.name', 'eventParticipant.participant.hash_id', 'status'],
            'DatabaseNotification' => ['data->title', 'data->body'],
            default => [],
        };
        if (!$fields) return $query;
        return $query->where(function (Builder $group) use ($fields, $pattern) {
            foreach ($fields as $field) {
                if (str_contains($field, '.')) {
                    $parts = explode('.', $field);
                    $column = array_pop($parts);
                    $group->orWhereHas(implode('.', $parts), fn ($related) => $related->where($column, 'like', $pattern));
                } else {
                    $group->orWhere($group->getModel()->qualifyColumn($field), 'like', $pattern);
                }
            }
        });
    }
}
