<?php

namespace App\Http\Requests\Admin;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class NewsCommentAnalyticsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('Admin') ?? false;
    }

    public function rules(): array
    {
        return [
            'period' => [
                'sometimes',
                'string',
                Rule::in(['7d', '30d', '90d', 'custom']),
            ],
            'days' => [
                'sometimes',
                'integer',
                Rule::in([7, 30, 90]),
            ],
            'date_from' => [
                'required_if:period,custom',
                'nullable',
                'date_format:Y-m-d',
            ],
            'date_to' => [
                'required_if:period,custom',
                'nullable',
                'date_format:Y-m-d',
                'after_or_equal:date_from',
            ],
            'moderator_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id'),
            ],
            'news_post_id' => [
                'nullable',
                'integer',
                Rule::exists('news_posts', 'id'),
            ],
            'compare' => [
                'sometimes',
                'boolean',
            ],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $period = $this->input('period');
                $days = $this->input('days');

                // Reject conflicting preset filters.
                if (
                    is_string($period)
                    && in_array(
                        $period,
                        ['7d', '30d', '90d'],
                        true
                    )
                    && $days !== null
                    && (int) $days !== (int) rtrim($period, 'd')
                ) {
                    $validator->errors()->add(
                        'days',
                        'সময়সীমা ও দিনের সংখ্যা একই হতে হবে।'
                    );
                }

                // Custom dates must not be combined with preset day counts.
                if ($period === 'custom' && $days !== null) {
                    $validator->errors()->add(
                        'days',
                        'কাস্টম সময়সীমার সঙ্গে দিনের সংখ্যা দেওয়া যাবে না।'
                    );
                }

                if ($period !== 'custom') {
                    return;
                }

                $from = $this->input('date_from');
                $to = $this->input('date_to');

                if (! is_string($from) || ! is_string($to)) {
                    return;
                }

                try {
                    $start = CarbonImmutable::createFromFormat(
                        '!Y-m-d',
                        $from
                    );

                    $end = CarbonImmutable::createFromFormat(
                        '!Y-m-d',
                        $to
                    );

                    if (
                        $start === false
                        || $end === false
                    ) {
                        return;
                    }

                    if ($start->diffInDays($end) > 365) {
                        $validator->errors()->add(
                            'date_to',
                            'সর্বোচ্চ ৩৬৬ দিনের তথ্য নির্বাচন করা যাবে।'
                        );
                    }
                } catch (\Throwable) {
                    // Standard date validation handles invalid dates.
                }
            },
        ];
    }
}
