<?php

namespace App\Http\Requests;

use App\Enums\DriverStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDriverRequest extends FormRequest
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
        $driverId = $this->route('driver')?->id ?? $this->route('driver');

        return [
            'name' => ['sometimes', 'string', 'max:120'],
            'phone' => ['sometimes', 'string', 'max:30', Rule::unique('drivers', 'phone')->ignore($driverId)],
            'email' => ['nullable', 'email', 'max:150'],
            'license_number' => ['sometimes', 'string', 'max:60', Rule::unique('drivers', 'license_number')->ignore($driverId)],
            'vehicle_type_id' => ['nullable', 'exists:vehicle_types,id'],
            'vehicle_number' => ['nullable', 'string', 'max:30'],
            'vehicle_model' => ['nullable', 'string', 'max:100'],
            'status' => ['sometimes', Rule::enum(DriverStatus::class)],
            'rating' => ['sometimes', 'numeric', 'min:1', 'max:5'],
        ];
    }
}
