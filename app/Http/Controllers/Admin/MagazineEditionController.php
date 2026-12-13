<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Magazine\MagazineEditionCalendar;
use App\Domain\Magazine\MagazineEditionPeriod;
use App\Domain\Magazine\MagazineEditionStatus;
use App\Domain\Magazine\MagazineEditionType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MagazineEditionRequest;
use App\Models\User;
use App\Services\Magazine\MagazineCoverUpload;
use App\Services\Magazine\MagazineEditionDraftService;
use App\Services\Magazine\MagazineEditionGenerationService;
use App\Services\Magazine\MagazineEditionMetadataService;
use App\Services\Magazine\MagazineEditionRepository;
use Closure;
use DomainException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Throwable;

final class MagazineEditionController extends Controller
{
    public function index(MagazineEditionRequest $request, MagazineEditionRepository $repository): JsonResponse
    {
        return $this->respond(function () use ($request, $repository): JsonResponse {
            $type = $request->has('type') ? MagazineEditionType::from($request->string('type')->toString()) : null;
            $status = $request->has('status') ? MagazineEditionStatus::from($request->string('status')->toString()) : null;
            $rows = $repository->paginate(
                $type,
                $status,
                $request->has('year') ? $request->integer('year') : null,
                $request->has('week') ? $request->integer('week') : null,
                $request->has('calendar_year') ? $request->integer('calendar_year') : null,
                $request->has('calendar_month') ? $request->integer('calendar_month') : null,
                $request->integer('per_page', 20),
                $request->integer('page', 1),
                $request->has('search') ? $request->string('search')->toString() : null,
            );

            return response()->json($rows);
        });
    }

    public function show(MagazineEditionRequest $request, int $edition, MagazineEditionRepository $repository): JsonResponse
    {
        return $this->respond(function () use ($edition, $repository): JsonResponse {
            $row = $repository->findById($edition);

            return $row === null ? $this->error('edition_not_found', 404) : response()->json(['data' => $row]);
        });
    }

    public function store(MagazineEditionRequest $request, MagazineEditionDraftService $drafts): JsonResponse
    {
        $actor = $this->actor($request);

        return $this->respond(function () use ($request, $drafts, $actor): JsonResponse {
            $year = $request->integer('year');
            $period = $request->string('type')->toString() === 'weekly'
                ? MagazineEditionPeriod::weekly($year, $request->integer('week'))
                : MagazineEditionPeriod::monthly($year, $request->integer('month'));
            $row = $drafts->ensureDraft($period, $actor);

            return response()->json(['data' => $row], $row->wasRecentlyCreated ? 201 : 200);
        });
    }

    public function preview(MagazineEditionRequest $request, MagazineEditionGenerationService $generation): JsonResponse
    {
        return $this->respond(fn (): JsonResponse => response()->json(['data' => $generation->preview($generation->reference())]));
    }

    public function generate(MagazineEditionRequest $request, MagazineEditionGenerationService $generation, MagazineEditionCalendar $calendar, MagazineEditionDraftService $drafts): JsonResponse
    {
        $actor = $this->actor($request);

        return $this->respond(function () use ($request, $generation, $calendar, $drafts, $actor): JsonResponse {
            $periods = $calendar->currentDraftCandidates($generation->reference());
            if ($request->has('expected_weekly_key') && [$request->input('expected_weekly_key'), $request->input('expected_monthly_key')] !== array_map(static fn ($period) => $period->key, $periods)) {
                return $this->error('generation_preview_stale', 409);
            }

            // The scheduler uses a system actor. Explicit administrator generation must retain the authenticated actor.
            $rows = DB::transaction(function () use ($periods, $drafts, $actor): array {
                $rows = [];
                foreach ($periods as $period) {
                    $rows[] = $drafts->ensureDraft($period, $actor);
                }

                return $rows;
            }, 3);
            $created = false;
            foreach ($rows as $row) {
                $created = $created || $row->wasRecentlyCreated;
            }

            return response()->json(['data' => $rows], $created ? 201 : 200);
        });
    }

    public function update(MagazineEditionRequest $request, int $edition, MagazineEditionMetadataService $metadata, MagazineCoverUpload $covers): JsonResponse
    {
        $actor = $this->actor($request);

        return $this->respond(function () use ($request, $edition, $metadata, $covers, $actor): JsonResponse {
            $patch = $request->safe()->only(['title', 'slug', 'description', 'cover_image']);
            $file = $request->file('cover_file');
            $path = null;
            if ($file instanceof UploadedFile) {
                $path = $covers->store($file);
                $patch['cover_image'] = $path;
            }

            try {
                $row = $metadata->update($edition, $request->integer('version'), $patch, $actor);
            } catch (DomainException|InvalidArgumentException|ModelNotFoundException|UniqueConstraintViolationException $exception) {
                // Known rejected transactions cannot reference this new random path.
                if ($path !== null) {
                    Storage::disk('public')->delete($path);
                }

                throw $exception;
            }

            // On an ambiguous commit or storage failure retain the new file for review.
            // Never delete old covers: historical audit snapshots can reference them.
            return response()->json(['data' => $row]);
        });
    }

    private function actor(MagazineEditionRequest $request): int
    {
        $actor = $request->user();
        abort_unless($actor instanceof User && $actor->hasRole('Admin'), 403);

        return (int) $actor->getKey();
    }

    /** @param  Closure(): JsonResponse  $operation */
    private function respond(Closure $operation): JsonResponse
    {
        try {
            return $operation()->header('Cache-Control', 'private, no-store');
        } catch (ModelNotFoundException) {
            return $this->error('edition_not_found', 404);
        } catch (DomainException $exception) {
            return $this->error(match ($exception->getMessage()) {
                'Stale edition version.' => 'stale_version',
                'Edition slug already exists.' => 'slug_conflict',
                'Published or archived edition slug is immutable.' => 'slug_immutable',
                default => 'edition_conflict',
            }, 409);
        } catch (UniqueConstraintViolationException) {
            return $this->error('edition_conflict', 409);
        } catch (InvalidArgumentException) {
            return $this->error('invalid_edition_input', 422);
        } catch (Throwable $exception) {
            report($exception);

            return $this->error('edition_operation_failed', 500);
        }
    }

    private function error(string $code, int $status): JsonResponse
    {
        return response()->json(['message' => $code, 'code' => $code], $status)->header('Cache-Control', 'private, no-store');
    }
}
