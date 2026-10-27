<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MajorEventRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $guest = $this->routeIs('api.major-events.guest-register');
        $required = $guest ? 'required' : 'sometimes';

        return [
            'name' => [$required, 'string', 'max:255'],
            'email' => [$guest && !$this->filled('contact_email') ? 'required' : 'nullable', 'email', 'max:255'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'phone' => [$required, 'string', 'max:20'],
            'gender' => [$required, Rule::in(['male', 'female'])],
            'jersey_size' => [$required, Rule::in(['XS', 'S', 'M', 'L', 'XL', 'XXL'])],
            'address' => [$required, 'string', 'max:1000'],
            'emergency_contact' => [$required, 'string', 'max:255'],
            'emergency_phone' => [$required, 'string', 'max:20'],
            'guest_access_token' => ['nullable', 'string', 'size:64'],
            'community' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'run_category_id' => ['nullable', 'string', 'max:80'],
            'payment_method' => ['nullable', Rule::in(['transfer', 'qris'])],
            'payment_proof' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'consent' => ['accepted'],
        ];
    }
}
