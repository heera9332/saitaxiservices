<?php

namespace App\Http\Requests;

use App\Enums\TripType;
use App\Support\PaymentSettings;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'booking_no' => ['required_without:trip', 'nullable', 'string', 'max:40'],
            'trip' => ['required_without:booking_no', 'nullable', 'array'],
            'trip.trip_type' => ['required_with:trip', Rule::enum(TripType::class)],
            'trip.pickup_location' => ['required_with:trip', 'string', 'max:255'],
            'trip.drop_location' => ['required_with:trip', 'string', 'max:255'],
            'trip.ride_date' => ['required_with:trip', 'date_format:Y-m-d'],
            'trip.ride_time' => ['required_if:trip.trip_type,round_trip', 'nullable', 'date_format:H:i'],
            'trip.return_date' => ['exclude_unless:trip.trip_type,round_trip', 'required_with:trip', 'date_format:Y-m-d', 'after_or_equal:trip.ride_date'],
            'trip.return_time' => ['exclude_unless:trip.trip_type,round_trip', 'required_with:trip', 'date_format:H:i'],
            'trip.duration_hours' => ['exclude_unless:trip.trip_type,local', 'required_with:trip', 'numeric', 'min:1', 'max:72', 'multiple_of:0.5'],
            'trip.distance_km' => ['exclude_if:trip.trip_type,local', 'required_with:trip', 'numeric', 'min:1', 'max:5000'],
            'trip.car_id' => ['required_with:trip', 'integer', Rule::exists('cars', 'id')->where('status', true)],
            'trip.disability_status' => ['nullable', Rule::in(['Yes', 'No'])],
            'trip.disability_note' => ['exclude_unless:trip.disability_status,Yes', 'nullable', 'string', 'max:500'],
            'trip.note' => ['nullable', 'string', 'max:1000'],
            'payment_method' => [
                'required',
                'string',
                Rule::in(['cod', 'razorpay']),
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! PaymentSettings::isMethodEnabled((string) $value)) {
                        $fail('The selected payment method is not currently available.');
                    }
                },
            ],
            'customer_note' => ['nullable', 'string', 'max:1000'],
            'billing' => ['required', 'array'],
            'billing.first_name' => ['required', 'string', 'max:120'],
            'billing.last_name' => ['nullable', 'string', 'max:120'],
            'billing.company' => ['nullable', 'string', 'max:160'],
            'billing.address_1' => ['nullable', 'string', 'max:255'],
            'billing.address_2' => ['nullable', 'string', 'max:255'],
            'billing.city' => ['nullable', 'string', 'max:120'],
            'billing.state' => ['nullable', 'string', 'max:120'],
            'billing.postcode' => ['nullable', 'string', 'max:20'],
            'billing.country' => ['nullable', 'string', 'size:2'],
            'billing.email' => ['required', 'email', 'max:255'],
            'billing.phone' => ['required', 'string', 'max:40'],
        ];
    }

    /** @return list<callable(Validator): void> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (! is_array($this->input('trip')) || $validator->errors()->hasAny(['trip.ride_date', 'trip.ride_time', 'trip.return_date', 'trip.return_time'])) {
                    return;
                }

                $now = now('Asia/Kolkata');
                $rideDate = (string) $this->input('trip.ride_date');
                $rideTime = (string) $this->input('trip.ride_time', '');
                $pickup = $rideDate.' '.$rideTime;

                if ($rideDate < $now->toDateString() || ($rideTime !== '' && $pickup <= $now->format('Y-m-d H:i'))) {
                    $validator->errors()->add('trip.ride_date', 'Choose a future pickup time.');
                }

                if (
                    $this->input('trip.trip_type') === 'round_trip'
                    && $rideDate === (string) $this->input('trip.return_date')
                    && (string) $this->input('trip.return_time') <= $rideTime
                ) {
                    $validator->errors()->add('trip.return_time', 'Return must be after pickup.');
                }
            },
        ];
    }
}
