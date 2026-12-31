<?php

namespace App\Http\Requests;

use App\Enums\TourBookingStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTourManagementRequest extends FormRequest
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
            'enquiry_date' => ['nullable', 'date'],
            'client_name' => ['required', 'string', 'max:150'],
            'contact_number' => ['nullable', 'string', 'max:40'],
            'client_city' => ['nullable', 'string', 'max:120'],
            'package_details' => ['nullable', 'string'],
            'trip_start_date' => ['nullable', 'date'],
            'trip_end_date' => ['nullable', 'date'],
            'pickup_location' => ['nullable', 'string', 'max:255'],
            'pickup_time' => ['nullable', 'string', 'max:20'],
            'drop_location' => ['nullable', 'string', 'max:255'],
            'drop_time' => ['nullable', 'string', 'max:20'],
            'no_of_adults' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'car_type' => ['nullable', 'string', 'max:100'],
            'car_charges_per_day' => ['nullable', 'numeric', 'min:0'],
            'car_number' => ['nullable', 'string', 'max:40'],
            'driver_name' => ['nullable', 'string', 'max:120'],
            'driver_contact' => ['nullable', 'string', 'max:40'],
            'hotel_room_type' => ['nullable', 'string', 'max:120'],
            'hotel_charges' => ['nullable', 'numeric', 'min:0'],
            'guide_service' => ['sometimes', Rule::in(['Yes', 'No'])],
            'guide_charges' => ['nullable', 'numeric', 'min:0'],
            'advance_payment_received' => ['nullable', 'numeric', 'min:0'],
            'total_balance_amount' => ['nullable', 'numeric'],
            'first_followup_date' => ['nullable', 'date'],
            'second_followup_date' => ['nullable', 'date'],
            'last_followup_date' => ['nullable', 'date'],
            'review' => ['nullable', Rule::in(['Yes', 'No'])],
            'total_amount' => ['nullable', 'numeric', 'min:0'],
            'booking_status' => ['sometimes', Rule::enum(TourBookingStatus::class)],
            'remarks' => ['nullable', 'string'],
        ];
    }
}
