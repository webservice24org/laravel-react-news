<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MagazineLifecycleRequest;
use App\Models\MagazineEdition;
use App\Models\User;
use App\Services\Magazine\MagazineEditionArchiveService;
use App\Services\Magazine\MagazineEditionPublicationService;
use App\Services\Magazine\MagazinePublicationReadiness;
use Closure;
use DomainException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use InvalidArgumentException;
use Throwable;

final class MagazineLifecycleController extends Controller
{
    public function readiness(MagazineLifecycleRequest $request, int $edition, MagazinePublicationReadiness $service): JsonResponse
    {
        return $this->respond(function () use ($request, $edition, $service): JsonResponse {
            $data = $service->inspect($edition, $request->integer('version'));
            if ($data['version'] !== $request->integer('version')) {
                return $this->error('stale_version', 409);
            }

            return response()->json(['data' => $data]);
        });
    }

    public function publish(MagazineLifecycleRequest $request, int $edition, MagazineEditionPublicationService $service): JsonResponse
    {
        return $this->respond(fn (): JsonResponse => $this->mutation($service->publish($edition, $request->integer('version'), $this->actor($request))));
    }

    public function archive(MagazineLifecycleRequest $request, int $edition, MagazineEditionArchiveService $service): JsonResponse
    {
        return $this->respond(fn (): JsonResponse => $this->mutation($service->archive($edition, $request->integer('version'), $this->actor($request))));
    }

    public function restore(MagazineLifecycleRequest $request, int $edition, MagazineEditionArchiveService $service): JsonResponse
    {
        return $this->respond(fn (): JsonResponse => $this->mutation($service->restore($edition, $request->integer('version'), $this->actor($request))));
    }

    private function actor(MagazineLifecycleRequest $request): int
    {
        $user = $request->user();
        if ($user instanceof User) {
            return (int) $user->getKey();
        }

        throw new InvalidArgumentException('Invalid administrator.');
    }

    private function mutation(MagazineEdition $edition): JsonResponse
    {
        $raw = $edition->getRawOriginal();

        return response()->json(['data' => [
            'id' => (int) $edition->getKey(),
            'version' => (int) $edition->getAttribute('version'),
            'status' => $raw['status'],
            'published_at' => $raw['published_at'],
            'archived_at' => $raw['archived_at'],
        ]]);
    }

    /** @param  Closure(): JsonResponse  $operation */
    private function respond(Closure $operation): JsonResponse
    {
        try {
            return $operation()->header('Cache-Control', 'private, no-store');
        } catch (ModelNotFoundException) {
            return $this->error('edition_not_found', 404);
        } catch (DomainException $exception) {
            $message = $exception->getMessage();
            if (str_starts_with($message, 'Publication readiness failed: ') || str_starts_with($message, 'Restoration readiness failed: ')) {
                return $this->error('readiness_failed', 409);
            }

            return match ($message) {
                'Stale edition version.' => $this->error('stale_version', 409),
                'Edition version limit reached.' => $this->error('version_limit', 409),
                default => $this->error('lifecycle_conflict', 409),
            };
        } catch (InvalidArgumentException $exception) {
            return match ($exception->getMessage()) {
                'Invalid administrator.' => $this->error('forbidden', 403),
                'Magazine edition not found.' => $this->error('edition_not_found', 404),
                default => $this->error('invalid_lifecycle_state', 422),
            };
        } catch (Throwable $exception) {
            report($exception);

            return $this->error('lifecycle_operation_failed', 500);
        }
    }

    private function error(string $code, int $status): JsonResponse
    {
        return response()->json(['message' => $code, 'code' => $code], $status)->header('Cache-Control', 'private, no-store');
    }
}
