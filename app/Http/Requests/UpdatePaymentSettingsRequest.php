<?php

namespace App\Http\Requests;

use App\Support\PaymentSettings;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdatePaymentSettingsRequest extends FormRequest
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
            'currency' => ['required', 'string', 'size:3'],
            'cod' => ['required', 'array'],
            'cod.enabled' => ['required', 'boolean'],
            'cod.title' => ['required', 'string', 'max:100'],
            'cod.description' => ['nullable', 'string', 'max:500'],
            'razorpay' => ['required', 'array'],
            'razorpay.enabled' => ['required', 'boolean'],
            'razorpay.title' => ['required', 'string', 'max:100'],
            'razorpay.description' => ['nullable', 'string', 'max:500'],
            'razorpay.key_id' => ['nullable', 'string', 'max:200'],
            'razorpay.key_secret' => ['nullable', 'string', 'max:200'],
            'razorpay.webhook_secret' => ['nullable', 'string', 'max:200'],
            'razorpay.sandbox' => ['required', 'boolean'],
        ];
    }

    /** @return list<callable(Validator): void> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (! $this->boolean('razorpay.enabled')) {
                    return;
                }

                $current = PaymentSettings::get()['razorpay'];
                $keyId = trim((string) $this->input('razorpay.key_id', ''));
                $keySecret = trim((string) $this->input('razorpay.key_secret', ''));

                if ($keyId === '') {
                    $validator->errors()->add('razorpay.key_id', 'Razorpay Key ID is required when Razorpay is enabled.');
                }

                if ($keySecret === '' && $current['key_secret'] === '') {
                    $validator->errors()->add('razorpay.key_secret', 'Razorpay Key Secret is required when Razorpay is enabled.');
                }
            },
        ];
    }
}
