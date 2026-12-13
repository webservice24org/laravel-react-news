<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ReorderHomepageSectionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('Admin') === true;
    }

    public function rules(): array
    {
        return [
            'order' => 'required|array|list',
            'order.*' => 'required|integer|min:1|distinct',
            'homepage_layout_id' => 'missing',
            'layout' => 'missing',
            'id' => 'missing',
        ];
    }
}
