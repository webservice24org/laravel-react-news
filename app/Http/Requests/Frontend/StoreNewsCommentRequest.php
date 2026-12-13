<?php

namespace App\Http\Requests\Frontend;

use Illuminate\Foundation\Http\FormRequest;

class StoreNewsCommentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'guest_name' => [
                'required',
                'string',
                'min:2',
                'max:100',
            ],
            'guest_email' => [
                'required',
                'email:rfc',
                'max:254',
            ],
            'body' => [
                'required',
                'string',
                'min:3',
                'max:3000',
            ],
            'parent_id' => [
                'nullable',
                'integer',
                'exists:news_comments,id',
            ],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'guest_name' => trim((string) $this->input('guest_name', '')),
            'guest_email' => mb_strtolower(
                trim((string) $this->input('guest_email', ''))
            ),
            'body' => trim((string) $this->input('body', '')),
        ]);
    }

    public function messages(): array
    {
        return [
            'guest_name.required' => 'আপনার নাম লিখুন।',
            'guest_name.min' => 'নাম কমপক্ষে ২ অক্ষরের হতে হবে।',
            'guest_email.required' => 'আপনার ইমেইল ঠিকানা লিখুন।',
            'guest_email.email' => 'সঠিক ইমেইল ঠিকানা লিখুন।',
            'body.required' => 'আপনার মন্তব্য লিখুন।',
            'body.min' => 'মন্তব্য কমপক্ষে ৩ অক্ষরের হতে হবে।',
            'body.max' => 'মন্তব্য সর্বোচ্চ ৩০০০ অক্ষরের হতে পারবে।',
            'parent_id.exists' => 'নির্বাচিত মন্তব্যটি পাওয়া যায়নি।',
            'guest_name.max' => 'নাম সর্বোচ্চ ১০০ অক্ষরের হতে পারবে।',
            'guest_email.max' => 'ইমেইল ঠিকানা সর্বোচ্চ ২৫৪ অক্ষরের হতে পারবে।',
            'body.string' => 'সঠিক মন্তব্য লিখুন।',
            'parent_id.integer' => 'উত্তর দেওয়ার মন্তব্যটি সঠিক নয়।',
        ];
    }

    public function attributes(): array
    {
        return [
            'guest_name' => 'নাম',
            'guest_email' => 'ইমেইল ঠিকানা',
            'body' => 'মন্তব্য',
            'parent_id' => 'উত্তর দেওয়ার মন্তব্য',
        ];
    }
}
