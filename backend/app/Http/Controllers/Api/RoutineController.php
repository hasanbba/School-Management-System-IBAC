<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Subject;
use App\Models\Teacher;
use Illuminate\Http\JsonResponse;

class RoutineController extends Controller
{
    /**
     * Minimal lookup lists for the routine page, safe to show to read-only users
     * (no teacher salary, NID or contact details).
     */
    public function options(): JsonResponse
    {
        return response()->json([
            'classes' => SchoolClass::query()->orderBy('sort_order')->orderBy('id')->get(['id', 'name']),
            'sections' => Section::query()->orderBy('name')->get(['id', 'name', 'class_id']),
            'subjects' => Subject::query()->orderBy('name')->get(['id', 'name']),
            'teachers' => Teacher::query()->whereNull('deleted_at')->orderBy('name')->get(['id', 'name']),
            'academic_years' => AcademicYear::query()->orderByDesc('id')->get(['id', 'name', 'is_current']),
        ]);
    }
}
