<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreCategoryRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $category = $this->route('category');
        if (! $this->filled('slug') && (! $category || $this->has('slug'))) {
            $name = $this->input('name');
            $this->merge(['slug' => $category?->slug ?? (is_string($name) ? Str::slug($name) : null)]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $categoryId = $this->route('category')?->id;

        return [
            'parent_id' => ['nullable', 'integer', Rule::exists('categories', 'id')],
            'name' => $this->isMethod('patch') ? ['sometimes', 'required', 'string', 'max:120'] : ['required', 'string', 'max:120'],
            'slug' => ['sometimes', 'required', 'alpha_dash', 'string', 'max:140', Rule::unique('categories', 'slug')->ignore($categoryId)],
            'description' => ['nullable', 'string', 'max:1000'],
            'status' => ['sometimes', Rule::in(['active', 'inactive'])],
        ];
    }
}
