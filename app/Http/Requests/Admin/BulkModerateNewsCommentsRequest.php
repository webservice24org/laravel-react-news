<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BulkModerateNewsCommentsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('Admin') ?? false;
    }

    public function rules(): array
    {
        return [
            'comment_ids' => [
                'required',
                'array',
                'min:1',
                'max:100',
            ],
            'comment_ids.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('news_comments', 'id')
                    ->whereNull('deleted_at'),
            ],
            'status' => [
                'required',
                Rule::in([
                    'approved',
                    'rejected',
                    'hidden',
                ]),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'comment_ids.required' => 'অন্তত একটি মন্তব্য নির্বাচন করুন।',
            'comment_ids.min' => 'অন্তত একটি মন্তব্য নির্বাচন করুন।',
            'comment_ids.max' => 'একবারে সর্বোচ্চ ১০০টি মন্তব্য নির্বাচন করা যাবে।',
            'comment_ids.*.distinct' => 'একই মন্তব্য একাধিকবার নির্বাচন করা যাবে না।',
            'comment_ids.*.exists' => 'নির্বাচিত মন্তব্যের একটি পাওয়া যায়নি।',
            'status.in' => 'মডারেশন অ্যাকশন সঠিক নয়।',
        ];
    }
}
