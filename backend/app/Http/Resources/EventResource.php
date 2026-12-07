<?php

namespace App\Http\Resources;

use App\Helpers\ImageHelper;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EventResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'category' => new CategoryResource($this->whenLoaded('category')),
            'title' => $this->title,
            'slug' => $this->slug,
            'description' => $this->description,
            'location' => $this->location,
            'address' => $this->address,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'image' => $this->image,
            'image_url' => ImageHelper::getUrl($this->image),
            'banner' => $this->banner,
            'banner_url' => ImageHelper::getUrl($this->banner),
            'event_logo_url' => ImageHelper::getUrl($this->event_logo),
            'rundown_pdf_url' => ImageHelper::getUrl($this->rundown_pdf),
            'run_categories' => $this->run_categories ?? [],
            'participant_notes' => $this->participant_notes,
            'route_title' => $this->route_title,
            'route_description' => $this->route_description,
            'route_map_url' => $this->route_map_url,
            'route_elevation' => $this->route_elevation,
            'route_water_stations' => $this->route_water_stations,
            'route_surface' => $this->route_surface,
            'route_gpx_note' => $this->route_gpx_note,
            'key_points' => $this->key_points,
            'start_date' => $this->start_date?->copy()->timezone('Asia/Makassar')->toIso8601String(),
            'end_date' => $this->end_date?->copy()->timezone('Asia/Makassar')->toIso8601String(),
            'registration_start_date' => $this->registration_start_date?->copy()->timezone('Asia/Makassar')->toIso8601String(),
            'registration_end_date' => $this->registration_end_date?->copy()->timezone('Asia/Makassar')->toIso8601String(),
            'quota' => $this->quota,
            'price' => $this->price,
            'member_price' => $this->member_price,
            'payment_bank_name' => $this->payment_bank_name,
            'payment_account_number' => $this->payment_account_number,
            'payment_account_holder' => $this->payment_account_holder,
            'is_free_for_members' => $this->is_free_for_members,
            'is_major_event' => $this->whenLoaded('category', fn () => strcasecmp(trim((string) $this->category?->name), 'Major Events') === 0, false),
            'status' => $this->status,
            'remaining_quota' => $this->quota ? $this->remainingQuota() : -1,
            'registered_count' => $this->whenLoaded('eventParticipants', function () {
                return $this->eventParticipants
                    ->whereIn('payment_status', ['pending', 'confirmed'])
                    ->count();
            }, null),
            'creator' => $this->whenLoaded('createdBy', function () {
                return $this->createdBy ? ['id' => $this->createdBy->id, 'name' => $this->createdBy->name] : null;
            }, null),
            'schedules' => EventScheduleResource::collection($this->whenLoaded('schedules')),
            'sponsors' => $this->whenLoaded('sponsors', fn () => $this->sponsors->where('is_active', true)->where('pivot.status', 'approved')->sortBy('sort_order')->map(fn ($sponsor) => [
                'id' => $sponsor->id, 'name' => $sponsor->name, 'logo_url' => ImageHelper::getUrl($sponsor->logo),
                'tier' => in_array($sponsor->pivot?->package, ['platinum', 'gold', 'silver', 'bronze', 'media_partner', 'partner'], true) ? $sponsor->pivot->package : $sponsor->tier,
            ])->values()),
            'galleries' => $this->whenLoaded('galleries', function () {
                return $this->galleries
                    ->where('type', 'image')
                    ->where('is_featured', true)
                    ->sortBy([
                        ['is_featured', 'desc'],
                        ['sort_order', 'asc'],
                        ['id', 'asc'],
                    ])
                    ->map(fn ($gallery) => $gallery->source === 'gdrive'
                        ? ImageHelper::gdriveThumbUrl($gallery->google_drive_url, $gallery->google_drive_file_id)
                        : ImageHelper::getUrl($gallery->file_path))
                    ->values();
            }, []),
            'created_at' => $this->created_at,
        ];
    }
}
