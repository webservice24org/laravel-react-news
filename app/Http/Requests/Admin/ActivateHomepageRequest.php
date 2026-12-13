<?php

namespace App\Http\Requests\Admin;

use App\Domain\Homepage\HomepageLayoutKey;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ActivateHomepageRequest extends FormRequest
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
            'layout' => ['required', Rule::enum(HomepageLayoutKey::class)],
            'version' => ['required', 'integer', 'min:1', 'max:4294967294'],
        ];
    }
}
