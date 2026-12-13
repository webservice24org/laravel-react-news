<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Magazine\MagazineArticleAssignment;
use App\Domain\Magazine\MagazineArticleRole;
use App\Domain\Magazine\MagazineAssignmentMode;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MagazineArticleRequest;
use App\Models\MagazineEdition;
use App\Models\User;
use App\Services\Magazine\MagazineAutomaticAssignment;
use App\Services\Magazine\MagazineAutomaticSelection;
use App\Services\Magazine\MagazineEditionRepository;
use App\Services\Magazine\MagazineEditorialOrdering;
use App\Services\Magazine\MagazineEligibleArticleRepository;
use App\Services\Magazine\MagazineManualAssignment;
use Closure;
use DateTimeImmutable;
use DomainException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Throwable;

final class MagazineArticleController extends Controller
{
    public function index(MagazineArticleRequest $request, int $edition): JsonResponse
    {
        return $this->respond($edition, function (MagazineEdition $row) use ($request, $edition): JsonResponse {
            $rows = DB::table('magazine_edition_articles as a')->join('news_posts as n', 'n.id', '=', 'a.news_post_id')->where('a.magazine_edition_id', $edition)->orderBy('a.position')->paginate($request->integer('per_page', 20), ['a.id', 'a.news_post_id', 'a.position', 'a.role', 'n.news_title', 'n.slug', 'n.status', 'n.is_active', 'n.published_at'], 'page', $request->integer('page', 1));

            return response()->json(['data' => $rows->items(), 'total' => $rows->total(), 'current_page' => $rows->currentPage(), 'per_page' => $rows->perPage(), 'last_page' => $rows->lastPage(), 'version' => (int) $row->getAttribute('version')]);
        });
    }

    public function candidates(MagazineArticleRequest $request, int $edition, MagazineEligibleArticleRepository $repository): JsonResponse
    {
        return $this->respond($edition, fn (): JsonResponse => response()->json($repository->paginate($edition, now(), MagazineAssignmentMode::from($request->string('mode', 'automatic')->toString()), $request->boolean('allow_outside_period'), $request->filled('search') ? $request->string('search')->toString() : null, $this->category($request), $request->integer('per_page', 20), $request->integer('page', 1))));
    }

    public function preview(MagazineArticleRequest $request, int $edition, MagazineAutomaticSelection $selection): JsonResponse
    {
        return $this->respond($edition, fn (): JsonResponse => response()->json(['data' => $selection->preview($edition, now()->startOfSecond(), $request->integer('limit', 20), $this->category($request))]));
    }

    public function commit(MagazineArticleRequest $request, int $edition, MagazineAutomaticAssignment $assignment): JsonResponse
    {
        return $this->respond($edition, function () use ($request, $edition, $assignment): JsonResponse {
            $existing = [];
            foreach ($request->validated('existing') as $row) {
                $existing[] = new MagazineArticleAssignment((int) $row['newsPostId'], MagazineArticleRole::from($row['role']), (int) $row['position']);
            }

            return $this->mutation($assignment->commit($edition, $request->integer('version'), $this->actor($request), $this->ids($request, 'article_ids'), $existing, new DateTimeImmutable($request->string('as_of')->toString()), $request->integer('limit', 20), $this->category($request)));
        });
    }

    public function assign(MagazineArticleRequest $request, int $edition, MagazineManualAssignment $assignment): JsonResponse
    {
        return $this->respond($edition, fn (): JsonResponse => $this->mutation($assignment->assign($edition, $request->integer('version'), $this->actor($request), $this->ids($request, 'article_ids'), MagazineArticleRole::from($request->string('role', 'standard')->toString()), $request->boolean('allow_outside_period'))));
    }

    public function remove(MagazineArticleRequest $request, int $edition, MagazineManualAssignment $assignment): JsonResponse
    {
        return $this->respond($edition, fn (): JsonResponse => $this->mutation($assignment->remove($edition, $request->integer('version'), $this->actor($request), $this->ids($request, 'article_ids'))));
    }

    public function editorial(MagazineArticleRequest $request, int $edition, MagazineEditorialOrdering $ordering): JsonResponse
    {
        return $this->respond($edition, function () use ($request, $edition, $ordering): JsonResponse {
            $roles = [];
            foreach ($request->validated('roles', []) as $row) {
                $roles[(int) $row['article_id']] = MagazineArticleRole::from($row['role']);
            }

            return $this->mutation($ordering->update($edition, $request->integer('version'), $this->actor($request), $request->has('ordered_article_ids') ? $this->ids($request, 'ordered_article_ids') : null, $roles));
        });
    }

    private function category(MagazineArticleRequest $request): ?int
    {
        return $request->filled('category_id') ? $request->integer('category_id') : null;
    }

    /** @return list<int> */
    private function ids(MagazineArticleRequest $request, string $key): array
    {
        return array_values(array_map('intval', $request->validated($key)));
    }

    private function actor(MagazineArticleRequest $request): int
    {
        $user = $request->user();
        if ($user instanceof User) {
            return (int) $user->getKey();
        }

        throw new InvalidArgumentException('Invalid administrator.');
    }

    private function mutation(MagazineEdition $edition): JsonResponse
    {
        return response()->json(['data' => ['id' => (int) $edition->getKey(), 'version' => (int) $edition->getAttribute('version')]]);
    }

    /** @param  Closure(MagazineEdition): JsonResponse  $operation */
    private function respond(int $edition, Closure $operation): JsonResponse
    {
        try {
            $row = (new MagazineEditionRepository)->findById($edition);
            if ($row === null) {
                return $this->error('edition_not_found', 404);
            }

            return $operation($row)->header('Cache-Control', 'private, no-store');
        } catch (ModelNotFoundException) {
            return $this->error('edition_not_found', 404);
        } catch (DomainException $exception) {
            return $this->error($exception->getMessage() === 'Stale edition version.' ? 'stale_version' : 'article_conflict', 409);
        } catch (UniqueConstraintViolationException) {
            return $this->error('article_conflict', 409);
        } catch (InvalidArgumentException $exception) {
            return match ($exception->getMessage()) {
                'Invalid administrator.' => $this->error('forbidden', 403),
                'Magazine edition not found.' => $this->error('edition_not_found', 404),
                'Only draft editions may be edited.', 'Edition changed during preview. Refresh and retry.' => $this->error('article_conflict', 409),
                default => $this->error('invalid_article_input', 422),
            };
        } catch (Throwable $exception) {
            report($exception);

            return $this->error('article_operation_failed', 500);
        }
    }

    private function error(string $code, int $status): JsonResponse
    {
        return response()->json(['message' => $code, 'code' => $code], $status)->header('Cache-Control', 'private, no-store');
    }
}
