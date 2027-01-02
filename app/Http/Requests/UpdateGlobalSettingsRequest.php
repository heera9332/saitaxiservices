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
            'company' => ['sometimes', 'array'],
            'company.name' => ['required_with:company', 'string', 'max:120'],
            'company.tagline' => ['nullable', 'string', 'max:400'],
            'company.phone' => ['required_with:company', 'string', 'max:40'],
            'company.phone_href' => ['nullable', 'string', 'max:40'],
            'company.whatsapp' => ['nullable', 'string', 'max:30'],
            'company.email' => ['nullable', 'email', 'max:150'],
            'company.address' => ['nullable', 'string', 'max:300'],
            'company.city' => ['nullable', 'string', 'max:100'],
            'company.region' => ['nullable', 'string', 'max:100'],
            'company.country' => ['nullable', 'string', 'size:2'],
            'company.social' => ['nullable', 'array'],
            'company.social.facebook' => ['nullable', 'url', 'max:255'],
            'company.social.instagram' => ['nullable', 'url', 'max:255'],
            'company.social.twitter' => ['nullable', 'url', 'max:255'],
            'company.locations' => ['nullable', 'array', 'max:50'],
            'company.locations.*' => ['string', 'max:80'],
            'company.services' => ['nullable', 'array', 'max:20'],
            'company.services.*.icon' => ['nullable', 'string', 'max:40'],
            'company.services.*.title' => ['required', 'string', 'max:100'],
            'company.services.*.description' => ['nullable', 'string', 'max:300'],
            'company.services.*.trip_type' => ['required', Rule::in(['local', 'one_way', 'round_trip'])],
            'company.routes' => ['nullable', 'array', 'max:30'],
            'company.routes.*.from' => ['required', 'string', 'max:100'],
            'company.routes.*.to' => ['required', 'string', 'max:100'],
            'company.routes.*.distance' => ['nullable', 'string', 'max:40'],
            'company.routes.*.duration' => ['nullable', 'string', 'max:40'],
            'company.routes.*.trip_type' => ['required', Rule::in(['local', 'one_way', 'round_trip'])],
            'company.benefits' => ['nullable', 'array', 'max:20'],
            'company.benefits.*.icon' => ['nullable', 'string', 'max:40'],
            'company.benefits.*.title' => ['required', 'string', 'max:100'],
            'company.benefits.*.description' => ['nullable', 'string', 'max:300'],
            'company.faqs' => ['nullable', 'array', 'max:30'],
            'company.faqs.*.question' => ['required', 'string', 'max:200'],
            'company.faqs.*.answer' => ['required', 'string', 'max:1000'],
        ];
    }
}
