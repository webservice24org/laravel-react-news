<?php

namespace App\Http\Requests\Admin;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class NewsCommentAnalyticsExportRequest extends NewsCommentAnalyticsRequest
{
    public function after(): array
    {
        return [
            ...parent::after(),
            function (Validator $validator): void {
                if (
                    $this->input('report') === 'comparison'
                    && ! $this->boolean('compare')
                ) {
                    $validator->errors()->add(
                        'compare',
                        'তুলনামূলক রিপোর্টের জন্য তুলনা চালু করুন।'
                    );
                }
            },
        ];
    }

    public function rules(): array
    {
        return [
            ...parent::rules(),

            'report' => [
                'required',
                'string',
                Rule::in([
                    'summary',
                    'submissions',
                    'moderations',
                    'moderators',
                    'articles',
                    'comparison',
                ]),
            ],
        ];
    }
}
