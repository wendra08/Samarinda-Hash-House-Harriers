<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MerchandiseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'size_options' => ['nullable', 'json'],
            'points_required' => ['nullable','integer','min:1','max:1000000'],
            'price_after_points' => ['nullable','required_with:points_required','numeric','min:0','lte:price'],
            'stock' => ['required', 'integer', 'min:0'],
            'image' => ['nullable', 'image', 'max:2048'],
            'status' => ['nullable', 'in:available,sold_out,discontinued'],
        ];
    }
}
