<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateHomepageSectionStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('Admin') === true;
    }

    public function rules(): array
    {
        return [
            'status' => 'required|boolean',
            'homepage_layout_id' => 'missing',
            'layout' => 'missing',
            'id' => 'missing',
        ];
    }
}
