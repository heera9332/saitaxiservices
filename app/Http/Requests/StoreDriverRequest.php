<?php

namespace App\Http\Requests;

use App\Enums\DriverStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDriverRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30', 'unique:drivers,phone'],
            'email' => ['nullable', 'email', 'max:150'],
            'license_number' => ['required', 'string', 'max:60', 'unique:drivers,license_number'],
            'vehicle_type_id' => ['nullable', 'exists:vehicle_types,id'],
            'vehicle_number' => ['nullable', 'string', 'max:30'],
            'vehicle_model' => ['nullable', 'string', 'max:100'],
            'status' => ['sometimes', Rule::enum(DriverStatus::class)],
        ];
    }
}
