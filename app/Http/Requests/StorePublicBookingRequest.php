<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StorePublicBookingRequest extends StoreBookingRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'name' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'ride_date' => ['required', 'date_format:Y-m-d'],
            'ride_time' => ['required_if:trip_type,round_trip', 'nullable', 'date_format:H:i'],
            'return_date' => ['exclude_unless:trip_type,round_trip', 'required', 'date_format:Y-m-d', 'after_or_equal:ride_date'],
            'return_time' => ['exclude_unless:trip_type,round_trip', 'required', 'date_format:H:i'],
            'duration_hours' => ['exclude_unless:trip_type,local', 'required', 'numeric', 'min:1', 'max:72', 'multiple_of:0.5'],
            'distance_km' => ['exclude_if:trip_type,local', 'required', 'numeric', 'min:1', 'max:5000'],
            'car_id' => ['required', 'integer', Rule::exists('cars', 'id')->where('status', true)],
            'vehicle_type' => ['exclude'],
            'disability_note' => ['exclude_unless:disability_status,Yes', 'nullable', 'string', 'max:500'],
        ];
    }

    /** @return list<callable(Validator): void> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['ride_date', 'ride_time', 'return_date', 'return_time'])) {
                    return;
                }

                $now = now('Asia/Kolkata');
                $pickup = $this->input('ride_date').' '.$this->input('ride_time');
                if ($this->input('ride_date') < $now->toDateString() || ($this->filled('ride_time') && $pickup <= $now->format('Y-m-d H:i'))) {
                    $validator->errors()->add('ride_date', 'Choose a future pickup time.');
                }

                if ($this->input('trip_type') === 'round_trip' && $this->input('ride_date') === $this->input('return_date') && $this->input('return_time') <= $this->input('ride_time')) {
                    $validator->errors()->add('return_time', 'Return must be after pickup.');
                }
            },
        ];
    }
}
