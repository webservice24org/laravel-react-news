<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Validator;

final class MagazineLifecycleRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && (bool) $user->getAttribute('is_active') && $user->roles()->where('name', 'Admin')->where('guard_name', 'web')->exists();
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['version' => ['required', 'integer', 'between:1,4294967295']];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if (array_diff(array_keys($this->all()), ['version']) !== []) {
                $validator->errors()->add('request', 'Unsupported request field.');
            }
            $value = $this->input('version');
            if (! is_int($value) && (! is_string($value) || preg_match('/\A[1-9][0-9]{0,9}\z/', $value) !== 1)) {
                $validator->errors()->add('version', 'A positive integer version is required.');
            }
            if ($this->isMethod('GET') || $this->isMethod('HEAD')) {
                if (! $this->query->has('version') || ! in_array($this->getContent(), ['', '[]', '{}'], true)) {
                    $validator->errors()->add('request', 'Use the query string for readiness.');
                }
            } elseif ($this->query->count() !== 0) {
                $validator->errors()->add('request', 'Use the request body for lifecycle operations.');
            }
        });
    }

    protected function failedAuthorization(): void
    {
        throw new HttpResponseException(response()->json(['message' => 'forbidden', 'code' => 'forbidden'], 403)->header('Cache-Control', 'private, no-store'));
    }

    protected function failedValidation(ValidatorContract $validator): void
    {
        throw new HttpResponseException(response()->json(['message' => 'invalid_lifecycle_input', 'code' => 'invalid_lifecycle_input', 'errors' => $validator->errors()], 422)->header('Cache-Control', 'private, no-store'));
    }
}
