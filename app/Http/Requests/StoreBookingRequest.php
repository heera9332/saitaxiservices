<?php

namespace App\Http\Requests;

use App\Enums\TripType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBookingRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_phone' => ['required', 'string', 'max:30'],
            'customer_email' => ['nullable', 'email', 'max:150'],
            'pickup_location' => ['required', 'string', 'max:255'],
            'dropoff_location' => ['required', 'string', 'max:255'],
            'pickup_at' => ['required', 'date'],
            'trip_type' => ['required', Rule::enum(TripType::class)],
            'vehicle_type_id' => ['required', 'exists:vehicle_types,id'],
            'passengers' => ['required', 'integer', 'min:1', 'max:16'],
            'distance_km' => ['nullable', 'numeric', 'min:1', 'max:5000'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
