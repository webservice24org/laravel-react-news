<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateVideoPostRequest extends FormRequest
{
    /**
     * Authorize.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Rules.
     */
    public function rules(): array
    {
        return [

            /*
            |--------------------------------------------------------------------------
            | Title & Slug
            |--------------------------------------------------------------------------
            */

            'title' => [
                'required',
                'string',
                'max:255',
            ],

            'slug' => [
                'required',
                'string',
                'max:255',

                Rule::unique('video_posts', 'slug')
                    ->ignore($this->video_post),
            ],

            /*
            |--------------------------------------------------------------------------
            | Categories
            |--------------------------------------------------------------------------
            */

            'categories' => [
                'required',
                'array',
                'min:1',
            ],

            'categories.*' => [
                'integer',
                'exists:video_categories,id',
            ],

            /*
            |--------------------------------------------------------------------------
            | Video
            |--------------------------------------------------------------------------
            */

            'video_type' => [
                'required',
                'in:youtube,upload,embed',
            ],

            'video_url' => [
                'nullable',
                'string',
                'required_unless:video_type,upload',
            ],

            /*
            |--------------------------------------------------------------------------
            | Thumbnail
            |--------------------------------------------------------------------------
            */

            'thumbnail' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp,avif',
                'max:5120',
            ],

            /*
            |--------------------------------------------------------------------------
            | Description
            |--------------------------------------------------------------------------
            */

            'description' => [
                'nullable',
                'string',
            ],

            /*
            |--------------------------------------------------------------------------
            | Options
            |--------------------------------------------------------------------------
            */

            'status' => [
                'boolean',
            ],

            'is_featured' => [
                'boolean',
            ],

            /*
            |--------------------------------------------------------------------------
            | Publish Date
            |--------------------------------------------------------------------------
            */

            'published_at' => [
                'nullable',
                'date',
            ],

        ];
    }

    /**
     * Custom Attributes.
     */
    public function attributes(): array
    {
        return [

            'categories' => 'video categories',

            'video_url' => 'video URL',

            'published_at' => 'publish date',

            'is_featured' => 'featured status',

        ];
    }

    /**
     * Custom Messages.
     */
    public function messages(): array
    {
        return [

            'categories.required' => 'Please select at least one video category.',

            'categories.min' => 'Please select at least one video category.',

            'categories.*.exists' => 'One or more selected categories are invalid.',

            'video_url.required_unless' => 'Video URL is required unless you upload a video.',

            'thumbnail.image' => 'Thumbnail must be an image.',

            'thumbnail.max' => 'Thumbnail size cannot exceed 5 MB.',

            'slug.unique' => 'This slug already exists.',

        ];
    }
}
