<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateVideoCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $category = $this->route('videoCategory');

        return [

            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'slug' => [

                'required',

                'string',

                'max:255',

                Rule::unique(
                    'video_categories',
                    'slug'
                )->ignore($category),

            ],

            'icon' => [
                'nullable',
                'string',
                'max:255',
            ],

            'description' => [
                'nullable',
                'string',
            ],

            'sort_order' => [
                'nullable',
                'integer',
                'min:0',
            ],

            'status' => [
                'boolean',
            ],

        ];
    }
}
