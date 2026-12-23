<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Subject;
use App\Models\Teacher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RoutineController extends Controller
{
    /**
     * Users who may view but not manage routines only see their own periods.
     * Returns false for unrestricted users, otherwise the linked teacher id
     * (0 when no teacher record is linked, which matches nothing).
     */
    private function restrictedTeacherId(Request $request): int|false
    {
        $user = $request->user();
        if ($user->can('manage-routine')) {
            return false;
        }

        $teacher = Teacher::query()
            ->whereNull('deleted_at')
            ->where(function ($query) use ($user) {
                $query->where('user_id', $user->id)
                    ->orWhere(fn ($byEmail) => $byEmail->whereNull('user_id')->whereRaw('lower(email) = ?', [strtolower((string) $user->email)]));
            })
            ->orderByRaw('user_id is null')
            ->first();

        return $teacher?->id ?? 0;
    }

    public function index(Request $request)
    {
        $teacherId = $this->restrictedTeacherId($request);
        if ($teacherId !== false) {
            $request->merge(['teacher_id' => $teacherId > 0 ? $teacherId : -1]);
        }

        return app(GenericController::class)->index($request, 'routines');
    }

    public function show(Request $request, $id)
    {
        $teacherId = $this->restrictedTeacherId($request);
        $response = app(GenericController::class)->show('routines', $id);
        if ($teacherId !== false && (int) ($response->getData()->teacher_id ?? 0) !== $teacherId) {
            abort(403, 'You can only view your own routine.');
        }

        return $response;
    }

    /**
     * Minimal lookup lists for the routine page, safe to show to read-only users
     * (no teacher salary, NID or contact details).
     */
    public function options(Request $request): JsonResponse
    {
        $teacherId = $this->restrictedTeacherId($request);

        return response()->json([
            'my_teacher_id' => $teacherId === false ? null : $teacherId,
            'classes' => SchoolClass::query()->orderBy('sort_order')->orderBy('id')->get(['id', 'name']),
            'sections' => Section::query()->orderBy('name')->get(['id', 'name', 'class_id']),
            'subjects' => Subject::query()->orderBy('name')->get(['id', 'name']),
            'teachers' => Teacher::query()->whereNull('deleted_at')->when($teacherId !== false, fn ($query) => $query->where('id', $teacherId))->orderBy('name')->get(['id', 'name']),
            'academic_years' => AcademicYear::query()->orderByDesc('id')->get(['id', 'name', 'is_current']),
        ]);
    }
}
