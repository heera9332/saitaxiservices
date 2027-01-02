<?php

namespace App\Http\Requests;

use App\Models\Post;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateGlobalSettingsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['blog_page_id.not_in' => 'Choose a different page for the blog and homepage.'];
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $pageIds = Post::query()->published()->where('post_type', 'page')->pluck('id');

        return [
            'home_page_id' => ['present', 'nullable', 'integer', Rule::in($pageIds)],
            'blog_page_id' => ['present', 'nullable', 'integer', Rule::in($pageIds), Rule::notIn([$this->integer('home_page_id')])],
        ];
    }
}
