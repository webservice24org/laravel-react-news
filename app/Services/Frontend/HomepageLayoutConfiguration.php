<?php

namespace App\Services\Frontend;

use App\Domain\Homepage\HomepageCacheKeys;
use App\Domain\Homepage\HomepageLayoutKey;
use App\Domain\Homepage\HomepageLayoutSettings;
use App\Models\HomepageLayout;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class HomepageLayoutConfiguration
{
    /** @var array<string, array{fingerprint: string, settings: array<string, bool>}> */
    private array $normalized = [];

    public function __construct(private readonly HomepageLayoutSettings $schema) {}

    public function cacheKey(HomepageLayoutKey $key): string
    {
        return HomepageCacheKeys::settings($key);
    }

    /** @return array<string, bool> */
    public function resolve(HomepageLayoutKey $key): array
    {
        $layout = HomepageLayout::query()->useWritePdo()->where('key', $key->value)->firstOrFail();

        // Inspect the stored JSON before the model's array cast can hide a malformed value.
        $raw = $layout->getRawOriginal('settings');
        if ($raw !== null && ! is_string($raw)) {
            throw new InvalidArgumentException('Invalid stored homepage configuration.');
        }

        // Only memoize normalization of the freshly read value. Never memoize the database read.
        $fingerprint = HomepageCacheKeys::normalizedSettings($key, $raw);
        $memo = $this->normalized[$key->value] ?? null;
        if ($memo !== null && $memo['fingerprint'] === $fingerprint) {
            return $memo['settings'];
        }

        $settings = $raw === null || $raw === 'null' ? [] : json_decode($raw, true);
        if (! is_array($settings)) {
            throw new InvalidArgumentException('Invalid stored homepage configuration.');
        }

        $validated = $this->schema->resolve($key, $settings);
        $this->normalized[$key->value] = ['fingerprint' => $fingerprint, 'settings' => $validated];

        return $validated;
    }

    /** @param  array<array-key, mixed>  $settings */
    public function replace(HomepageLayoutKey $key, array $settings): void
    {
        $validated = $this->schema->resolve($key, $settings);
        DB::transaction(function () use ($key, $validated): void {
            $layout = HomepageLayout::query()->where('key', $key->value)->lockForUpdate()->firstOrFail();
            $layout->forceFill(['settings' => $validated])->saveOrFail();
            DB::afterCommit(function () use ($key): void {
                Cache::forget($this->cacheKey($key));
            });
        });
    }

    public function updateSetting(HomepageLayoutKey $key, string $name, bool $enabled): void
    {
        if (! array_key_exists($name, $this->schema->defaults($key))) {
            throw new InvalidArgumentException('Invalid homepage setting: '.$name);
        }

        DB::transaction(function () use ($key, $name, $enabled): void {
            $layout = HomepageLayout::query()->where('key', $key->value)->lockForUpdate()->firstOrFail();
            $raw = $layout->getRawOriginal('settings');
            if ($raw !== null && ! is_string($raw)) {
                throw new InvalidArgumentException('Invalid stored homepage configuration.');
            }

            $stored = $raw === null || $raw === 'null' ? [] : json_decode($raw, true);
            if (! is_array($stored)) {
                throw new InvalidArgumentException('Invalid stored homepage configuration.');
            }

            $settings = $this->schema->resolve($key, $stored);
            $settings[$name] = $enabled;
            $validated = $this->schema->resolve($key, $settings);
            $layout->forceFill(['settings' => $validated])->saveOrFail();

            DB::afterCommit(function () use ($key): void {
                Cache::forget($this->cacheKey($key));
            });
        });
    }
}
