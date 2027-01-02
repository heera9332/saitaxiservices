<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use App\Enums\TripType;
use App\Enums\UserRole;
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
            'customer_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', UserRole::Customer->value)],
            'driver_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', UserRole::Driver->value)],
            'name' => ['required_without:customer_id', 'nullable', 'string', 'max:120'],
            'phone' => ['required_without:customer_id', 'nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'pickup_location' => ['required', 'string', 'max:255'],
            'drop_location' => ['required', 'string', 'max:255'],
            'ride_date' => ['required', 'date'],
            'ride_time' => ['nullable', 'string', 'max:20'],
            'return_date' => ['nullable', 'date', 'after_or_equal:ride_date'],
            'return_time' => ['nullable', 'string', 'max:20'],
            'car_id' => ['nullable', 'exists:cars,id'],
            'vehicle_type' => ['nullable', 'string', 'max:120'],
            'trip_type' => ['required', Rule::enum(TripType::class)],
            'distance_km' => ['nullable', 'numeric', 'min:0', 'max:5000'],
            'duration_hours' => ['nullable', 'numeric', 'min:0.5', 'max:240'],
            'disability_status' => ['nullable', Rule::in(['Yes', 'No'])],
            'disability_note' => ['nullable', 'string', 'max:500'],
            'payment_method' => ['nullable', Rule::enum(PaymentMethod::class)],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
