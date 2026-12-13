<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MagazineAuditRequest;
use App\Services\Magazine\MagazineAuditReader;
use App\Services\Magazine\MagazineEditionRepository;
use Illuminate\Http\JsonResponse;
use Throwable;

final class MagazineAuditController extends Controller
{
    public function index(MagazineAuditRequest $request, string $edition, MagazineEditionRepository $editions, MagazineAuditReader $reader): JsonResponse
    {
        try {
            if ($editions->findById((int) $edition) === null) {
                return $this->reply(['message' => 'edition_not_found'], 404);
            }

            return $this->reply($reader->listing((int) $edition, $request->validated('action'), (int) $request->validated('page', 1), (int) $request->validated('per_page', 20)));
        } catch (Throwable $error) {
            report($error);

            return $this->reply(['message' => 'audit_operation_failed'], 500);
        }
    }

    public function show(MagazineAuditRequest $request, string $edition, string $event, MagazineEditionRepository $editions, MagazineAuditReader $reader): JsonResponse
    {
        try {
            if ($editions->findById((int) $edition) === null) {
                return $this->reply(['message' => 'edition_not_found'], 404);
            }
            $data = $reader->detail((int) $edition, (int) $event);

            return $data === null ? $this->reply(['message' => 'event_not_found'], 404) : $this->reply(['data' => $data]);
        } catch (Throwable $error) {
            report($error);

            return $this->reply(['message' => 'audit_operation_failed'], 500);
        }
    }

    /** @param  array<string, mixed>  $data */
    private function reply(array $data, int $status = 200): JsonResponse
    {
        return response()->json($data, $status)->header('Cache-Control', 'private, no-store');
    }
}
