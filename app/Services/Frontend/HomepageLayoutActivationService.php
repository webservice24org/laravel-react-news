<?php

namespace App\Services\Frontend;

use App\Domain\Homepage\HomepageLayoutKey;
use App\Domain\Homepage\HomepageLayoutRegistry;
use App\Domain\Homepage\HomepageLayoutStatus;
use App\Models\HomepageLayout;
use App\Models\HomepageLayoutActivation;
use App\Models\HomepageSetting;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Illuminate\Validation\ValidationException;

final class HomepageLayoutActivationService
{
    public function __construct(private readonly HomepageLayoutRegistry $registry) {}

    public function activate(User $actor, HomepageLayoutKey $key, int $version): bool
    {
        return $this->change($actor, $version, $key, null);
    }

    public function restore(User $actor, int $historyId, int $version): bool
    {
        return $this->change($actor, $version, null, $historyId);
    }

    private function change(User $actor, int $version, ?HomepageLayoutKey $key, ?int $historyId): bool
    {
        if (! $actor->exists || ! $actor->hasRole('Admin')) {
            throw new AuthorizationException;
        }

        return DB::transaction(function () use ($actor, $version, $key, $historyId): bool {
            $setting = HomepageSetting::query()->lockForUpdate()->findOrFail(HomepageSetting::SINGLETON_ID);
            if ($setting->version !== $version) {
                throw ValidationException::withMessages(['version' => 'Homepage selection changed. Reload and retry.']);
            }

            $query = HomepageLayout::query();
            if ($historyId !== null) {
                $history = HomepageLayoutActivation::query()->findOrFail($historyId);
                $query->whereKey($history->getRawOriginal('previous_layout_id'));
            } else {
                $query->where('key', $key?->value);
            }
            $target = $query->lockForUpdate()->firstOrFail();
            $rawKey = $target->getRawOriginal('key');
            $definition = is_string($rawKey) ? $this->registry->find($rawKey) : null;
            if ($definition === null || $target->getRawOriginal('status') !== HomepageLayoutStatus::Ready->value || ! View::exists($definition->view)) {
                throw ValidationException::withMessages(['layout' => 'Homepage design is not ready.']);
            }

            $targetId = (int) $target->getKey();
            if ($setting->active_layout_id === $targetId) {
                return false;
            }

            $previousId = $setting->active_layout_id;
            $setting->forceFill(['active_layout_id' => $targetId, 'version' => $version + 1])->saveOrFail();
            $event = new HomepageLayoutActivation;
            $event->forceFill([
                'previous_layout_id' => $previousId,
                'new_layout_id' => $targetId,
                'user_id' => $actor->getKey(),
                'action' => $historyId === null ? 'activate' : 'restore',
                'previous_version' => $version,
                'new_version' => $version + 1,
                'restored_from_id' => $historyId,
                'created_at' => now(),
            ])->saveOrFail();

            HomepageActivationCacheInvalidator::afterCommit();

            return true;
        });
    }
}
