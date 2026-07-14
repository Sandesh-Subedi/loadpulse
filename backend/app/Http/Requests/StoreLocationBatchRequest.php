<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreLocationBatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // device already authenticated by middleware
    }

    public function rules(): array
    {
        return [
            'pings' => ['required', 'array', 'min:1', 'max:500'],
            'pings.*.lat' => ['required', 'numeric', 'between:-90,90'],
            'pings.*.lng' => ['required', 'numeric', 'between:-180,180'],
            'pings.*.recorded_at' => ['required', 'date'],
            'pings.*.speed_mph' => ['nullable', 'numeric', 'between:0,200'],
            'pings.*.heading' => ['nullable', 'integer', 'between:0,359'],
            'pings.*.accuracy_m' => ['nullable', 'numeric', 'min:0'],
            'pings.*.source' => ['nullable', 'string', 'max:32'],
        ];
    }
}
