<?php

namespace App\Services\Magazine;

use App\Domain\Magazine\MagazineArticleRole;
use App\Domain\Magazine\MagazineEditionLifecycleRules;
use App\Domain\Magazine\MagazineEditionStatus;
use DateTimeImmutable;
use DateTimeZone;
use DomainException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use stdClass;

final class MagazineAuditReader
{
    private const FIELDS = ['id', 'homepage_layout_id', 'edition_type', 'edition_key', 'year', 'month', 'week', 'period_start', 'period_end', 'title', 'slug', 'description', 'cover_image', 'status', 'version', 'published_at', 'archived_at', 'created_by', 'updated_by', 'created_at', 'updated_at'];

    /** @return array<string, mixed> */
    public function listing(int $edition, ?string $action, int $page, int $perPage): array
    {
        $query = DB::table('magazine_edition_events as e')->leftJoin('users as u', 'u.id', '=', 'e.actor_id')->where('e.magazine_edition_id', $edition)->select('e.*', 'u.name as actor_name');
        if ($action !== null) {
            $query->where('e.action', $action);
        }
        $result = $query->orderByDesc('e.new_version')->orderByDesc('e.id')->paginate($perPage, ['*'], 'page', $page);

        return ['data' => array_map(fn (stdClass $row): array => $this->serialize($row), $result->items()), 'total' => $result->total(), 'current_page' => $result->currentPage(), 'per_page' => $result->perPage(), 'last_page' => $result->lastPage()];
    }

    /** @return array<string, mixed>|null */
    public function detail(int $edition, int $event): ?array
    {
        $row = DB::table('magazine_edition_events as e')->leftJoin('users as u', 'u.id', '=', 'e.actor_id')->where('e.magazine_edition_id', $edition)->where('e.id', $event)->select('e.*', 'u.name as actor_name')->first();

        return $row === null ? null : $this->serialize($row);
    }

    /** @return array<string, mixed>|null */
    private function snapshot(?string $json): ?array
    {
        if ($json === null) {
            return null;
        }

        $decoded = json_decode($json, true);
        if (! is_array($decoded)) {
            return null;
        }

        return array_filter(array_intersect_key($decoded, array_flip(self::FIELDS)), static fn (mixed $value): bool => $value === null || is_string($value) || is_int($value));
    }

    /** @return list<array{news_post_id: int, position: int, role: string}>|null */
    private function assignments(?string $json, int $edition): ?array
    {
        $decoded = $json === null ? null : json_decode($json, true);
        if (! is_array($decoded) || ! is_array($decoded['assignments'] ?? null) || ! array_is_list($decoded['assignments'])) {
            return null;
        }
        $rows = [];
        $positions = [];
        foreach ($decoded['assignments'] as $row) {
            if (! is_array($row)) {
                return null;
            }
            $id = filter_var($row['news_post_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $position = filter_var($row['position'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 4294967295]]);
            $owner = filter_var($row['magazine_edition_id'] ?? null, FILTER_VALIDATE_INT);
            $role = $row['role'] ?? null;
            if ($id === false || $position === false || $owner !== $edition || ! is_string($role) || MagazineArticleRole::tryFrom($role) === null || isset($rows[$id]) || isset($positions[$position])) {
                return null;
            }
            $rows[$id] = ['news_post_id' => $id, 'position' => $position, 'role' => $role];
            $positions[$position] = true;
        }
        $rows = array_values($rows);
        usort($rows, static fn (array $a, array $b): int => $a['position'] <=> $b['position']);

        return $rows;
    }

    /**
     * @param  list<array{news_post_id: int, position: int, role: string}>  $before
     * @param  list<array{news_post_id: int, position: int, role: string}>  $after
     * @return list<array<string, mixed>>
     */
    private function assignmentChanges(array $before, array $after): array
    {
        $old = array_column($before, null, 'news_post_id');
        $new = array_column($after, null, 'news_post_id');
        $ids = array_unique(array_merge(array_keys($old), array_keys($new)));
        sort($ids, SORT_NUMERIC);
        $changes = [];
        foreach ($ids as $id) {
            $a = $old[$id] ?? null;
            $b = $new[$id] ?? null;
            if ($a !== $b) {
                $changes[] = ['news_post_id' => $id, 'before' => $a, 'after' => $b, 'kind' => $a === null ? 'added' : ($b === null ? 'removed' : 'updated')];
            }
        }

        return $changes;
    }

    private function timestamp(mixed $value): ?DateTimeImmutable
    {
        if ($value === null) {
            return null;
        }
        if (! is_string($value)) {
            throw new InvalidArgumentException('Invalid audit timestamp.');
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $value, new DateTimeZone('Asia/Dhaka'));
        if ($date === false || $date->format('Y-m-d H:i:s') !== $value) {
            throw new InvalidArgumentException('Invalid audit timestamp.');
        }

        return $date;
    }

    /**
     * Validate this event against its own historical snapshots, not current news or edition state.
     *
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     * @param  list<array{news_post_id: int, position: int, role: string}>|null  $oldAssignments
     * @param  list<array{news_post_id: int, position: int, role: string}>|null  $newAssignments
     */
    private function lifecycleIntegrity(stdClass $row, ?array $before, ?array $after, ?array $oldAssignments, ?array $newAssignments): bool
    {
        if ($before === null || $after === null || $oldAssignments === null || $oldAssignments !== $newAssignments) {
            return false;
        }
        foreach (self::FIELDS as $field) {
            if (! array_key_exists($field, $before) || ! array_key_exists($field, $after)) {
                return false;
            }
            if (! in_array($field, ['status', 'version', 'published_at', 'archived_at', 'updated_at', 'updated_by'], true) && $before[$field] !== $after[$field]) {
                return false;
            }
        }
        if ((string) $before['id'] !== (string) $row->magazine_edition_id || (string) $after['id'] !== (string) $row->magazine_edition_id || (string) $before['version'] !== (string) $row->previous_version || (string) $after['version'] !== (string) $row->new_version) {
            return false;
        }
        $source = match ($row->action) {
            'publish' => MagazineEditionStatus::Draft,
            'archive' => MagazineEditionStatus::Published,
            'restore' => MagazineEditionStatus::Archived,
            default => null,
        };
        $target = $row->action === 'archive' ? MagazineEditionStatus::Archived : MagazineEditionStatus::Published;
        if ($source === null || $before['status'] !== $source->value || $after['status'] !== $target->value) {
            return false;
        }
        try {
            $asOf = $this->timestamp($row->created_at);
            if ($asOf === null) {
                return false;
            }
            $plan = (new MagazineEditionLifecycleRules)->plan($source, $target, (int) $row->previous_version, (int) $row->previous_version, $this->timestamp($before['published_at']), $this->timestamp($before['archived_at']), $asOf);

            return $plan['version'] === (int) $row->new_version && $plan['published_at']->format('Y-m-d H:i:s') === $after['published_at'] && $plan['archived_at']?->format('Y-m-d H:i:s') === $after['archived_at'];
        } catch (DomainException|InvalidArgumentException) {
            return false;
        }
    }

    /** @return array<string, mixed> */
    private function serialize(stdClass $row): array
    {
        $before = $this->snapshot($row->before_snapshot);
        $after = $this->snapshot($row->after_snapshot);
        $historical = $after[$row->action === 'create' ? 'created_by' : 'updated_by'] ?? null;
        $actor = ['type' => 'unknown', 'id' => null, 'name' => null];
        if ($row->actor_id !== null && $row->actor_name !== null) {
            $actor = ['type' => 'administrator', 'id' => (int) $row->actor_id, 'name' => $row->actor_name];
        } elseif ($row->actor_id !== null || is_numeric($historical)) {
            $actor = ['type' => 'deleted', 'id' => (int) ($row->actor_id ?? $historical), 'name' => null];
        } elseif ($row->action === 'create' && $after !== null && array_key_exists('created_by', $after) && $after['created_by'] === null && array_key_exists('updated_by', $after) && $after['updated_by'] === null) {
            $actor = ['type' => 'system', 'id' => null, 'name' => null];
        }
        $lifecycle = in_array($row->action, ['publish', 'archive', 'restore'], true);
        $changes = [];
        foreach (['title', 'slug', 'description', 'cover_image'] as $field) {
            $old = $before[$field] ?? null;
            $new = $after[$field] ?? null;
            if ($old !== $new) {
                $changes[$field] = ['before' => $old, 'after' => $new];
            }
        }

        $editorial = in_array($row->action, ['assign_articles', 'remove_articles', 'update_editorial', 'assign_automatic_articles'], true);
        $oldAssignments = ($editorial || $lifecycle) ? $this->assignments($row->before_snapshot, (int) $row->magazine_edition_id) : null;
        $newAssignments = ($editorial || $lifecycle) ? $this->assignments($row->after_snapshot, (int) $row->magazine_edition_id) : null;
        $assignmentChanges = $oldAssignments !== null && $newAssignments !== null ? $this->assignmentChanges($oldAssignments, $newAssignments) : null;

        $integrity = $lifecycle ? $this->lifecycleIntegrity($row, $before, $after, $oldAssignments, $newAssignments) : null;
        if ($lifecycle) {
            $changes = [];
            if ($integrity && $before !== null && $after !== null) {
                foreach (['status', 'published_at', 'archived_at'] as $field) {
                    if ($before[$field] !== $after[$field]) {
                        $changes[$field] = ['before' => $before[$field], 'after' => $after[$field]];
                    }
                }
            } else {
                $oldAssignments = $newAssignments = $assignmentChanges = null;
            }
        }

        return ['lifecycle_integrity' => $integrity, 'before_assignments' => $oldAssignments, 'after_assignments' => $newAssignments, 'assignment_changes' => $assignmentChanges, 'id' => (int) $row->id, 'edition_id' => (int) $row->magazine_edition_id, 'action' => $row->action, 'previous_version' => (int) $row->previous_version, 'new_version' => (int) $row->new_version, 'actor' => $actor, 'created_at' => $row->created_at, 'before_snapshot' => $before, 'after_snapshot' => $after, 'changed_fields' => $changes];
    }
}
