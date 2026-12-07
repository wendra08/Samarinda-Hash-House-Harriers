<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class EventRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->has('run_categories_present') && ! $this->has('run_categories')) {
            $this->merge(['run_categories' => []]);
        }
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'category_id' => ['required', 'exists:categories,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'location' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'event_logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:5120'],
            'rundown_pdf' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
            'remove_event_logo' => ['sometimes', 'boolean'],
            'remove_rundown_pdf' => ['sometimes', 'boolean'],
            'run_categories' => ['sometimes', 'array', 'max:20'],
            'run_categories.*.id' => ['required', 'string', 'max:80', 'alpha_dash', 'distinct'],
            'run_categories.*.name' => ['required', 'string', 'max:255'],
            'run_categories.*.subtitle' => ['nullable', 'string', 'max:255'],
            'run_categories.*.description' => ['nullable', 'string', 'max:3000'],
            'participant_notes' => ['nullable', 'string', 'max:10000'],
            'route_title' => ['nullable', 'string', 'max:255'],
            'route_description' => ['nullable', 'string', 'max:10000'],
            'route_map_url' => ['nullable', 'url', 'max:3000', function ($attribute, $value, $fail) {
                $host = strtolower(parse_url($value, PHP_URL_HOST) ?? '');
                if (parse_url($value, PHP_URL_SCHEME) !== 'https' || ! in_array($host, ['google.com', 'www.google.com', 'maps.google.com', 'google.co.id', 'www.google.co.id', 'maps.google.co.id', 'maps.app.goo.gl', 'goo.gl'], true)) {
                    $fail('Gunakan link HTTPS Google Maps yang valid.');
                }
            }],
            'route_elevation' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'route_water_stations' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'route_surface' => ['nullable', 'string', 'max:255'],
            'route_gpx_note' => ['nullable', 'string', 'max:255'],
            'image' => ['nullable', 'image', 'max:2048'],
            'banner' => ['nullable', 'image', 'max:2048'],
            'key_points' => ['nullable', 'json'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'registration_start_date' => ['required', 'date'],
            'registration_end_date' => ['required', 'date', 'after:registration_start_date'],
            'quota' => ['nullable', 'integer', 'min:1'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'member_price' => ['nullable', 'numeric', 'min:0'],
            'payment_bank_name' => ['nullable', 'string', 'max:100'],
            'payment_bank_custom' => ['nullable', 'string', 'max:100'],
            'payment_account_number' => ['nullable', 'string', 'max:60'],
            'payment_account_holder' => ['nullable', 'string', 'max:150'],
            'is_free_for_members' => ['sometimes', 'boolean'],
            'status' => ['nullable', 'in:draft,publish,ongoing,completed,cancelled'],
        ];
    }
}
