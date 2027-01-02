<?php

namespace App\Http\Requests;

use App\Support\PaymentSettings;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
            'booking_no' => ['required', 'string', 'max:40'],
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
}
