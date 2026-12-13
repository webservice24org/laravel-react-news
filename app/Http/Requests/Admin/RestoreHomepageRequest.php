<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

final class RestoreHomepageRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->hasRole('Admin');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'history_id' => ['required', 'integer', 'min:1'],
            'version' => ['required', 'integer', 'min:1', 'max:4294967294'],
        ];
    }
}
