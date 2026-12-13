<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Validator;

final class MagazineAuditRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->hasRole('Admin');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return $this->routeIs('admin.magazine-editions.history.index') ? [
            'action' => ['sometimes', 'required', 'in:create,update_metadata,assign_articles,remove_articles,update_editorial,assign_automatic_articles,publish,archive,restore'],
            'page' => ['sometimes', 'required', 'integer', 'min:1', 'max:1000000'],
            'per_page' => ['sometimes', 'required', 'integer', 'min:1', 'max:100'],
        ] : [];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            foreach (array_diff(array_keys($this->all()), array_keys($this->rules())) as $field) {
                $validator->errors()->add((string) $field, 'Unsupported field.');
            }
        });
    }

    protected function failedValidation(ValidatorContract $validator): void
    {
        throw new HttpResponseException(response()->json(['message' => 'invalid_audit_input', 'errors' => $validator->errors()], 422)->header('Cache-Control', 'private, no-store'));
    }
}
