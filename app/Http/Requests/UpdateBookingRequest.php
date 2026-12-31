<?php

namespace App\Http\Requests;

use App\Enums\BookingStatus;
use App\Enums\TripType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBookingRequest extends FormRequest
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
            'customer_name' => ['sometimes', 'string', 'max:120'],
            'customer_phone' => ['sometimes', 'string', 'max:30'],
            'customer_email' => ['nullable', 'email', 'max:150'],
            'pickup_location' => ['sometimes', 'string', 'max:255'],
            'dropoff_location' => ['sometimes', 'string', 'max:255'],
            'pickup_at' => ['sometimes', 'date'],
            'trip_type' => ['sometimes', Rule::enum(TripType::class)],
            'vehicle_type_id' => ['sometimes', 'nullable', 'exists:vehicle_types,id'],
            'driver_id' => ['sometimes', 'nullable', 'exists:drivers,id'],
            'passengers' => ['sometimes', 'integer', 'min:1', 'max:16'],
            'distance_km' => ['sometimes', 'nullable', 'numeric', 'min:1', 'max:5000'],
            'estimated_fare' => ['sometimes', 'numeric', 'min:0'],
            'status' => ['sometimes', Rule::enum(BookingStatus::class)],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
