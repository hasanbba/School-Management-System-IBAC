<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ClassRoutine;
use App\Models\Notice;
use App\Models\Teacher;
use App\Models\TeacherAttendance;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class TeacherPortalController extends Controller
{
    private const DAYS = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

    public function me(Request $request): JsonResponse
    {
        $teacher = Teacher::forUser($request->user());
        if (! $teacher) {
            return response()->json(['error' => 'No teacher profile is linked to this login. Please contact the school office.'], 404);
        }

        $routines = ClassRoutine::query()
            ->with(['schoolClass:id,name', 'subject:id,name'])
            ->where('teacher_id', $teacher->id)
            ->orderBy('start_time')
            ->get(['id', 'class_id', 'section_id', 'subject_id', 'day_of_week', 'start_time', 'end_time', 'room_no'])
            ->sortBy(fn (ClassRoutine $routine) => array_search($routine->day_of_week, self::DAYS, true) * 100000 + (int) str_replace(':', '', substr((string) $routine->start_time, 0, 5)))
            ->values();

        $today = Carbon::today();
        $monthStart = $today->copy()->startOfMonth()->toDateString();
        $attendance = TeacherAttendance::query()
            ->where('teacher_id', $teacher->id)
            ->whereBetween('date', [$monthStart, $today->copy()->endOfMonth()->toDateString()])
            ->get(['date', 'status', 'in_time', 'out_time']);
        $counts = $attendance->countBy('status');

        return response()->json([
            'teacher' => $teacher->only(['id', 'name', 'designation', 'qualification', 'email', 'phone', 'photo', 'joining_date']),
            'today' => $today->format('l'),
            'routines' => $routines,
            'classes' => $routines->pluck('schoolClass.name')->filter()->unique()->values(),
            'attendance' => [
                'month' => $today->format('Y-m'),
                'present' => (int) ($counts['present'] ?? 0),
                'absent' => (int) ($counts['absent'] ?? 0),
                'leave' => (int) ($counts['leave'] ?? 0),
                'recent' => $attendance->sortByDesc('date')->take(5)->values(),
            ],
            'notices' => Notice::currentlyVisible(['all', 'teachers'])->latest()->take(10)->get(['id', 'title', 'body', 'publish_date', 'expiry_date']),
        ]);
    }
}
