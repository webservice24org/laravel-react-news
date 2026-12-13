<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ModerateNewsCommentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('Admin') ?? false;
    }

    public function rules(): array
    {
        return [
            'status' => [
                'required',
                'string',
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
            'status.required' => 'মডারেশন অবস্থা নির্বাচন করুন।',
            'status.in' => 'নির্বাচিত মডারেশন অবস্থা সঠিক নয়।',
        ];
    }
}
