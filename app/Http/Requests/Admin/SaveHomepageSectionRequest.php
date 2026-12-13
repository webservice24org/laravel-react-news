<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class SaveHomepageSectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('Admin') === true;
    }

    public function rules(): array
    {
        return [
            'content_type' => 'required|in:news,video,gallery,podcast',
            'type' => 'required|string|max:255',
            'category_slug' => 'nullable|string|max:255|exists:categories,slug',
            'video_category_id' => 'nullable|integer|exists:video_categories,id',
            'limit' => 'required|integer|min:1|max:50',
            'advertisement_id' => 'nullable|integer|exists:advertisements,id',
            'homepage_layout_id' => 'missing',
            'layout' => 'missing',
            'category_id' => 'missing',
            'order' => 'missing',
            'status' => 'missing',
            'id' => 'missing',
        ];
    }
}
