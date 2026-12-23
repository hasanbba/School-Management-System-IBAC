<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\ExamSchedule;
use App\Models\SchoolClass;
use App\Models\SchoolSetting;
use App\Models\Section;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdmitCardController extends Controller
{
    public function options()
    {
        $setting = SchoolSetting::first();

        return response()->json([
            'exams' => Exam::with('academicYear:id,name')->orderByDesc('start_date')->orderByDesc('id')->get(['id', 'academic_year_id', 'name', 'start_date', 'end_date', 'status']),
            'classes' => SchoolClass::orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'academic_year_id']),
            'sections' => $setting?->section_enabled ? Section::orderBy('class_id')->orderBy('name')->get(['id', 'class_id', 'name']) : [],
            'school' => [
                'name' => $setting?->school_name ?: 'SchoolERP',
                'address' => $setting?->address,
                'phone' => $setting?->phone,
                'section_enabled' => (bool) ($setting?->section_enabled ?? false),
            ],
        ]);
    }

    public function students(Request $request)
    {
        $filters = $request->validate([
            'exam_id' => ['required', 'integer', 'exists:exams,id'],
            'class_id' => ['required', 'string'],
            'section_id' => ['nullable', 'integer', 'exists:sections,id'],
        ]);

        $exam = Exam::with('academicYear:id,name')->findOrFail($filters['exam_id']);
        $class = $filters['class_id'] === 'all'
            ? null
            : SchoolClass::findOrFail(validator(['class_id' => $filters['class_id']], ['class_id' => ['required', 'integer', 'exists:school_classes,id']])->validate()['class_id']);
        $students = Student::query()
            ->with(['schoolClass:id,name', 'section:id,class_id,name'])
            ->when($class, fn ($query) => $query->where('class_id', $class->id))
            ->where('status', 'active')
            ->when($class && ($filters['section_id'] ?? null), fn ($query) => $query->where('section_id', $filters['section_id']))
            ->orderBy('class_id')
            ->orderByRaw($this->numericRollFirstExpression())
            ->orderByRaw($this->rollNumberExpression())
            ->orderBy('name')
            ->get(['id', 'student_id', 'name', 'name_bangla', 'class_id', 'section_id', 'roll_no', 'gender']);
        $schedules = ExamSchedule::with('subject:id,name')
            ->where('exam_id', $exam->id)
            ->when($class, fn ($query) => $query->where('class_id', $class->id))
            ->when($class && ($filters['section_id'] ?? null), fn ($query) => $query->where(fn ($sectionQuery) => $sectionQuery->whereNull('section_id')->orWhere('section_id', $filters['section_id'])))
            ->orderBy('exam_date')->orderBy('start_time')->get();

        return response()->json([
            'exam' => $exam,
            'class' => $class,
            'students' => $students,
            'schedules' => $schedules,
        ]);
    }

    private function numericRollFirstExpression(): string
    {
        return DB::connection()->getDriverName() === 'sqlite'
            ? "CASE WHEN roll_no <> '' AND roll_no NOT GLOB '*[^0-9]*' THEN 0 ELSE 1 END"
            : 'CASE WHEN roll_no REGEXP "^[0-9]+$" THEN 0 ELSE 1 END';
    }

    private function rollNumberExpression(): string
    {
        return DB::connection()->getDriverName() === 'sqlite'
            ? 'CAST(roll_no AS INTEGER)'
            : 'CAST(roll_no AS UNSIGNED)';
    }
}
