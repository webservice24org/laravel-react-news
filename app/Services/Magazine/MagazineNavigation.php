<?php

namespace App\Services\Magazine;

use Illuminate\Support\Facades\DB;

final class MagazineNavigation
{
    private const MAX_ROWS = 1000;

    private const MAX_DEPTH = 16;

    /** @return list<array<string, mixed>> */
    public function resolve(string $currentUrl): array
    {
        $rows = DB::table('menus')->useWritePdo()
            ->orderBy('order')->orderBy('id')->limit(self::MAX_ROWS + 1)
            ->get(['id', 'parent_id', 'title', 'url', 'type', 'order']);

        return $this->project($rows->map(static fn ($row): array => (array) $row), $currentUrl);
    }

    /**
     * @param  iterable<array<string, mixed>>  $rows  Menu Manager rows in saved order
     * @return list<array<string, mixed>>
     */
    public function project(iterable $rows, string $currentUrl): array
    {
        $groups = [];
        $seen = [];
        $count = 0;
        foreach ($rows as $row) {
            if (++$count > self::MAX_ROWS) {
                return [];
            }
            $id = filter_var($row['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($id === false || isset($seen[$id])) {
                return [];
            }
            $seen[$id] = true;
            $parent = $row['parent_id'] ?? null;
            $parent = $parent === null ? 0 : filter_var($parent, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($parent === false || $parent === $id) {
                continue;
            }
            $title = $row['title'] ?? null;
            if (! is_string($title) || trim($title) === '' || strlen($title) > 1020 || preg_match('//u', $title) !== 1 || preg_match('/[\x00-\x1f\x7f]/', $title) !== 0 || ! in_array($row['type'] ?? null, ['category', 'subcategory', 'custom'], true)) {
                continue;
            }
            $groups[$parent][] = ['id' => $id, 'title' => $title, 'url' => $this->safeUrl($row['url'] ?? null)];
        }

        return $this->branch($groups, 0, 1, $currentUrl);
    }

    /**
     * @param  array<int, list<array{id:int,title:string,url:?string}>>  $groups
     * @return list<array<string, mixed>>
     */
    private function branch(array $groups, int $parent, int $depth, string $currentUrl): array
    {
        if ($depth > self::MAX_DEPTH) {
            return [];
        }
        $result = [];
        foreach ($groups[$parent] ?? [] as $item) {
            $children = $this->branch($groups, $item['id'], $depth + 1, $currentUrl);
            if ($item['url'] === null && $children === []) {
                continue;
            }
            $result[] = [
                'title' => $item['title'],
                'url' => $item['url'],
                'active' => $item['url'] !== null && $this->active($item['url'], $currentUrl),
                'children' => $children,
            ];
        }

        return $result;
    }

    public function safeUrl(mixed $url): ?string
    {
        if (! is_string($url) || $url === '' || strlen($url) > 1020 || preg_match('//u', $url) !== 1 || preg_match('~[\x00-\x20\x7f\\\\]~', $url) !== 0) {
            return null;
        }
        $decoded = rawurldecode($url);
        if (preg_match('~[\x00-\x1f\x7f\\\\]~', $decoded) !== 0) {
            return null;
        }
        if (str_starts_with($url, '/')) {
            return str_starts_with($decoded, '//') ? null : $url;
        }
        $parts = parse_url($url);
        if (filter_var($url, FILTER_VALIDATE_URL) === false || $parts === false || ! in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true) || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
            return null;
        }

        return $url;
    }

    private function active(string $url, string $currentUrl): bool
    {
        $target = parse_url($url);
        $current = parse_url($currentUrl);
        if ($target === false || $current === false || isset($target['query']) || isset($target['fragment'])) {
            return false;
        }
        if (! str_starts_with($url, '/')) {
            $scheme = strtolower($target['scheme'] ?? '');
            $currentScheme = strtolower($current['scheme'] ?? '');
            if ($scheme !== $currentScheme || strtolower($target['host'] ?? '') !== strtolower($current['host'] ?? '') || ($target['port'] ?? ($scheme === 'https' ? 443 : 80)) !== ($current['port'] ?? ($currentScheme === 'https' ? 443 : 80))) {
                return false;
            }
        }

        return rtrim($target['path'] ?? '/', '/') === rtrim($current['path'] ?? '/', '/');
    }
}
