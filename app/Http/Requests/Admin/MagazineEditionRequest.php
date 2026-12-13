<?php

namespace App\Http\Requests\Admin;

use App\Domain\Magazine\MagazineEditionStatus;
use App\Domain\Magazine\MagazineEditionType;
use App\Models\User;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Routing\Route;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use LogicException;

final class MagazineEditionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->hasRole('Admin');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $route = $this->route();

        return match ($route instanceof Route ? $route->getName() : null) {
            'admin.magazine-editions.index' => [
                'type' => ['sometimes', Rule::enum(MagazineEditionType::class)],
                'search' => ['sometimes', 'required', 'string', 'max:100'],
                'status' => ['sometimes', Rule::enum(MagazineEditionStatus::class)],
                'year' => ['sometimes', 'required', 'integer', 'between:1900,9998'],
                'week' => ['sometimes', 'required', 'integer', 'between:1,53'],
                'calendar_year' => ['sometimes', 'required', 'integer', 'between:1900,9998', 'required_with:calendar_month'],
                'calendar_month' => ['sometimes', 'required', 'integer', 'between:1,12', 'required_with:calendar_year'],
                'per_page' => ['sometimes', 'required', 'integer', 'between:1,100'],
                'page' => ['sometimes', 'required', 'integer', 'between:1,1000000'],
            ],
            'admin.magazine-editions.store' => [
                'type' => ['required', Rule::enum(MagazineEditionType::class)],
                'year' => ['required', 'integer', 'between:1900,9998'],
                'week' => ['required_if:type,weekly', 'prohibited_unless:type,weekly', 'integer', 'between:1,53'],
                'month' => ['required_if:type,monthly', 'prohibited_unless:type,monthly', 'integer', 'between:1,12'],
            ],
            'admin.magazine-editions.update' => [
                'version' => ['required', 'integer', 'between:1,4294967295'],
                'title' => ['sometimes', 'required', 'string', 'max:255'],
                'slug' => ['sometimes', 'required', 'string', 'max:191', 'regex:/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/'],
                'description' => ['sometimes', 'nullable', 'string', 'max:60000'],
                'cover_image' => ['sometimes', 'nullable', 'string', 'max:255'],
            ],
            'admin.magazine-editions.cover' => [
                'version' => ['required', 'integer', 'between:1,4294967295'],
                'title' => ['sometimes', 'required', 'string', 'max:255'],
                'slug' => ['sometimes', 'required', 'string', 'max:191', 'regex:/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/'],
                'description' => ['sometimes', 'nullable', 'string', 'max:60000'],
                'cover_file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:max_width=4096,max_height=4096'],
            ],
            'admin.magazine-editions.generate' => [
                'expected_weekly_key' => ['sometimes', 'required', 'string', 'regex:/\Aweekly-[0-9]{4}-w[0-9]{2}\z/', 'required_with:expected_monthly_key'],
                'expected_monthly_key' => ['sometimes', 'required', 'string', 'regex:/\Amonthly-[0-9]{4}-[0-9]{2}\z/', 'required_with:expected_weekly_key'],
            ],
            'admin.magazine-editions.show', 'admin.magazine-editions.preview' => [],
            default => throw new LogicException('Unknown magazine request.'),
        };
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($this->has('expected_weekly_key') !== $this->has('expected_monthly_key')) {
                $validator->errors()->add('expected_weekly_key', 'Both expected edition keys are required together.');
            }
            foreach (array_diff(array_keys($this->all()), array_keys($this->rules())) as $field) {
                $validator->errors()->add((string) $field, 'Unsupported request field.');
            }
        });
    }

    protected function failedValidation(ValidatorContract $validator): void
    {
        throw new HttpResponseException(response()->json([
            'message' => 'Invalid edition request.',
            'errors' => $validator->errors(),
        ], 422)->header('Cache-Control', 'private, no-store'));
    }
}
