<?php

namespace App\Http\Requests\Admin;

use App\Domain\Homepage\HomepageLayoutKey;
use App\Domain\Homepage\HomepageLayoutSettings;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateHomepageLayoutSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->hasRole('Admin');
    }

    /** @return array<string, mixed> */
    public function rules(HomepageLayoutSettings $settings): array
    {
        $layout = is_string($this->input('layout')) ? HomepageLayoutKey::tryFrom($this->input('layout')) : null;
        $settingNames = $layout === null ? [] : array_keys($settings->defaults($layout));

        return [
            'layout' => ['required', Rule::enum(HomepageLayoutKey::class)],
            'setting' => ['required', 'string', Rule::in($settingNames)],
            'enabled' => ['required', 'boolean'],
        ];
    }
}
