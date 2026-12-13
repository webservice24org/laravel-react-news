<?php

namespace App\Http\Requests\Admin;

use App\Domain\Magazine\MagazineArticleRole;
use App\Domain\Magazine\MagazineAssignmentMode;
use App\Models\User;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Routing\Route;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use LogicException;

final class MagazineArticleRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && (bool) $user->getAttribute('is_active') && $user->hasRole('Admin');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $paging = ['page' => ['sometimes', 'required', 'integer', 'between:1,1000000'], 'per_page' => ['sometimes', 'required', 'integer', 'between:1,100']];
        $selection = ['limit' => ['sometimes', 'required', 'integer', 'between:1,100'], 'category_id' => ['sometimes', 'nullable', 'integer', 'min:1']];
        $version = ['version' => ['required', 'integer', 'between:1,4294967295']];
        $ids = ['article_ids' => ['required', 'array', 'list', 'min:1', 'max:100'], 'article_ids.*' => ['required', 'integer', 'min:1', 'distinct']];

        return match ($this->routeName()) {
            'admin.magazine-editions.articles.index' => $paging,
            'admin.magazine-editions.articles.candidates' => $paging + ['mode' => ['sometimes', 'required', Rule::enum(MagazineAssignmentMode::class)], 'allow_outside_period' => ['sometimes', 'required', 'boolean'], 'search' => ['sometimes', 'nullable', 'string', 'max:200'], 'category_id' => $selection['category_id']],
            'admin.magazine-editions.articles.preview' => $selection,
            'admin.magazine-editions.articles.commit' => $version + $selection + [
                'as_of' => ['required', 'date_format:Y-m-d\TH:i:sP'],
                'article_ids' => ['present', 'array', 'list', 'max:100'],
                'article_ids.*' => $ids['article_ids.*'],
                'existing' => ['present', 'array', 'list', 'max:10000'],
                'existing.*' => ['required', 'array:newsPostId,role,position'],
                'existing.*.newsPostId' => ['required', 'integer', 'min:1', 'distinct'],
                'existing.*.role' => ['required', Rule::enum(MagazineArticleRole::class)],
                'existing.*.position' => ['required', 'integer', 'between:1,4294967295', 'distinct'],
            ],
            'admin.magazine-editions.articles.assign' => $version + $ids + ['role' => ['sometimes', 'required', Rule::enum(MagazineArticleRole::class)], 'allow_outside_period' => ['sometimes', 'required', 'boolean']],
            'admin.magazine-editions.articles.remove' => $version + $ids,
            'admin.magazine-editions.articles.editorial' => $version + [
                'ordered_article_ids' => ['sometimes', 'array', 'list', 'max:10000'],
                'ordered_article_ids.*' => $ids['article_ids.*'],
                'roles' => ['sometimes', 'array', 'list', 'max:10000'],
                'roles.*' => ['required', 'array:article_id,role'],
                'roles.*.article_id' => ['required', 'integer', 'min:1', 'distinct'],
                'roles.*.role' => ['required', Rule::enum(MagazineArticleRole::class)],
            ],
            default => throw new LogicException('Unknown article request.'),
        };
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            foreach (array_diff(array_keys($this->all()), array_keys($this->rules())) as $field) {
                $validator->errors()->add((string) $field, 'Unsupported request field.');
            }
            if ($this->routeName() === 'admin.magazine-editions.articles.editorial' && ! $this->has('ordered_article_ids') && ! $this->has('roles')) {
                $validator->errors()->add('roles', 'An editorial operation is required.');
            }
        });
    }

    private function routeName(): ?string
    {
        $route = $this->route();

        return $route instanceof Route ? $route->getName() : null;
    }

    protected function failedValidation(ValidatorContract $validator): void
    {
        throw new HttpResponseException(response()->json(['message' => 'Invalid article request.', 'errors' => $validator->errors()], 422)->header('Cache-Control', 'private, no-store'));
    }
}
