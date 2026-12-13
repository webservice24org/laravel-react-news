<?php

namespace App\Services\Frontend;

use App\Domain\Homepage\HomepageLayoutKey;
use App\Models\HomepageLayout;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class HomepageSectionOrdering
{
    public function __construct(private HomepageSectionRepository $sections) {}

    public function reorder(HomepageLayoutKey $key, array $ids): void
    {
        DB::transaction(function () use ($key, $ids) {
            $this->lockLayout($key);
            $rows = $this->sections->forAdmin($key)->lockForUpdate()->get();
            $byId = $rows->keyBy('id');
            $ids = array_map('intval', $ids);
            foreach ($ids as $id) {
                abort_unless($byId->has($id), 404);
            }
            $active = $rows->filter(fn ($row) => (bool) $row->status)->pluck('id')->map(fn ($id) => (int) $id)->all();
            $expected = $active;
            $submitted = $ids;
            sort($expected);
            sort($submitted);
            if ($expected !== $submitted) {
                throw ValidationException::withMessages(['order' => 'Submit every active section exactly once.']);
            }
            $cursor = 0;
            foreach ($rows as $index => $row) {
                $target = $row->status ? $byId->get($ids[$cursor++]) : $row;
                if ($target !== null && (int) $target->order !== $index + 1) {
                    $target->update(['order' => $index + 1]);
                }
            }
        });
    }

    public function setStatus(HomepageLayoutKey $key, int $id, bool $status): void
    {
        DB::transaction(function () use ($key, $id, $status) {
            $this->lockLayout($key);
            $section = $this->sections->forAdmin($key)->lockForUpdate()->findOrFail($id);
            if ((bool) $section->status !== $status) {
                $section->update(['status' => $status]);
            }
        });
    }

    private function lockLayout(HomepageLayoutKey $key): void
    {
        HomepageLayout::query()->where('key', $key->value)->lockForUpdate()->firstOrFail();
    }
}
