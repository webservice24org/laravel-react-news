<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSocialCardTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $templateId = $this->route('social_card_template')?->id ?? $this->route('social_card_template');

        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'unique:social_card_templates,slug,'.$templateId],
            'width' => ['required', 'integer'],
            'height' => ['required', 'integer'],
            'background_type' => ['required', 'string'],
            'background_color' => ['nullable', 'string'],
            'background_image' => ['nullable', 'string'],
            'template_json' => ['required', 'array'],
            'status' => ['boolean'],
            'news_post_id' => [
                'nullable',
                'integer',
                'exists:news_posts,id',
            ],
        ];
    }
}
