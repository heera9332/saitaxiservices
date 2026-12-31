<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateThemeSettingsRequest extends FormRequest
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
            'preset' => ['sometimes', 'string', 'max:40'],
            'radius' => ['sometimes', 'string', 'regex:/^(0|[0-9]+(\.[0-9]+)?)(rem|px)$/'],
            'mode' => ['sometimes', Rule::in(['light', 'dark', 'system'])],
            'light' => ['sometimes', 'array'],
            'light.*' => ['string', 'max:64'],
            'dark' => ['sometimes', 'array'],
            'dark.*' => ['string', 'max:64'],
        ];
    }
}
