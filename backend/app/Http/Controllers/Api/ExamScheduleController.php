<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\ExamSchedule;
use App\Models\SchoolClass;
use App\Models\SchoolSetting;
use App\Models\Section;
use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ExamScheduleController extends Controller
{
    public function options()
    {
        return response()->json([
            'exams' => Exam::orderByDesc('start_date')->orderByDesc('id')->get(['id', 'name', 'academic_year_id']),
            'classes' => SchoolClass::orderBy('sort_order')->orderBy('name')->get(['id', 'name']),
            'subjects' => Subject::with('classes:id,name')->orderBy('name')->get(['id', 'name']),
            'sections' => SchoolSetting::first()?->section_enabled ? Section::orderBy('class_id')->orderBy('name')->get(['id', 'class_id', 'name']) : [],
        ]);
    }

    public function index(Request $request)
    {
        $filters = $request->validate([
            'exam_id' => ['nullable', 'integer', 'exists:exams,id'],
            'class_id' => ['nullable', 'integer', 'exists:school_classes,id'],
        ]);

        $schedules = ExamSchedule::with(['exam:id,name', 'schoolClass:id,name', 'section:id,name', 'subject:id,name'])
            ->when($filters['exam_id'] ?? null, fn ($query, $id) => $query->where('exam_id', $id))
            ->when($filters['class_id'] ?? null, fn ($query, $id) => $query->where('class_id', $id))
            ->orderBy('exam_date')->orderBy('start_time')->orderBy('class_id')->get();

        return response()->json(['data' => $schedules]);
    }

    public function store(Request $request)
    {
        $data = $this->validatedData($request);
        $this->ensureNoDuplicate($data);

        return response()->json(ExamSchedule::create($data)->load(['exam:id,name', 'schoolClass:id,name', 'section:id,name', 'subject:id,name']), 201);
    }

    public function storeMany(Request $request)
    {
        $payload = $request->validate([
            'schedules' => ['required', 'array', 'min:1', 'max:100'],
            'schedules.*.exam_id' => ['required', 'integer', 'exists:exams,id'],
            'schedules.*.class_id' => ['required', 'integer', 'exists:school_classes,id'],
            'schedules.*.section_id' => ['nullable', 'integer', 'exists:sections,id'],
            'schedules.*.subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'schedules.*.exam_date' => ['required', 'date'],
            'schedules.*.start_time' => ['required', 'date_format:H:i'],
            'schedules.*.end_time' => ['required', 'date_format:H:i'],
            'schedules.*.room' => ['nullable', 'string', 'max:120'],
            'schedules.*.instructions' => ['nullable', 'string', 'max:1000'],
        ]);

        $rowErrors = [];
        foreach ($payload['schedules'] as $index => $row) {
            if ($row['end_time'] <= $row['start_time']) {
                $rowErrors["schedules.{$index}.end_time"] = 'The end time must be later than the start time.';
            }
            if (!empty($row['section_id']) && !Section::whereKey($row['section_id'])->where('class_id', $row['class_id'])->exists()) {
                $rowErrors["schedules.{$index}.section_id"] = 'The selected section does not belong to this class.';
            }
            if (!Subject::query()->whereKey($row['subject_id'])->whereHas('classes', fn ($classes) => $classes->whereKey($row['class_id']))->exists()) {
                $rowErrors["schedules.{$index}.subject_id"] = 'This subject is not assigned to the selected class.';
            }
        }
        if ($rowErrors) {
            throw ValidationException::withMessages($rowErrors);
        }

        $created = DB::transaction(function () use ($payload) {
            $items = [];
            foreach ($payload['schedules'] as $index => $row) {
                $row['section_id'] = $row['section_id'] ?? null;
                $query = ExamSchedule::where('exam_id', $row['exam_id'])
                    ->where('class_id', $row['class_id'])
                    ->where('subject_id', $row['subject_id']);
                $row['section_id'] === null
                    ? $query->whereNull('section_id')
                    : $query->where('section_id', $row['section_id']);

                if ($query->exists()) {
                    throw ValidationException::withMessages([
                        "schedules.{$index}.subject_id" => 'A schedule for this subject, class, and section already exists in this exam. Remove the duplicate or edit the existing row.',
                    ]);
                }

                $items[] = ExamSchedule::create($row);
            }

            return $items;
        });

        return response()->json([
            'data' => collect($created)->map(fn (ExamSchedule $schedule) => $schedule->load(['exam:id,name', 'schoolClass:id,name', 'section:id,name', 'subject:id,name'])),
        ], 201);
    }

    public function update(Request $request, ExamSchedule $examSchedule)
    {
        $data = $this->validatedData($request);
        $this->ensureNoDuplicate($data, $examSchedule->id);
        $examSchedule->update($data);

        return response()->json($examSchedule->load(['exam:id,name', 'schoolClass:id,name', 'section:id,name', 'subject:id,name']));
    }

    public function destroy(ExamSchedule $examSchedule)
    {
        $examSchedule->delete();

        return response()->json(['ok' => true]);
    }

    private function validatedData(Request $request): array
    {
        $data = $request->validate([
            'exam_id' => ['required', 'integer', 'exists:exams,id'],
            'class_id' => ['required', 'integer', 'exists:school_classes,id'],
            'section_id' => ['nullable', 'integer', Rule::exists('sections', 'id')->where(fn ($query) => $query->where('class_id', $request->input('class_id')))],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'exam_date' => ['required', 'date'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'room' => ['nullable', 'string', 'max:120'],
            'instructions' => ['nullable', 'string', 'max:1000'],
        ]);

        $data['section_id'] = $data['section_id'] ?? null;
        if (! Subject::query()->whereKey($data['subject_id'])->whereHas('classes', fn ($classes) => $classes->whereKey($data['class_id']))->exists()) {
            throw ValidationException::withMessages(['subject_id' => 'This subject is not assigned to the selected class.']);
        }

        return $data;
    }

    private function ensureNoDuplicate(array $data, ?int $exceptId = null): void
    {
        $query = ExamSchedule::where('exam_id', $data['exam_id'])
            ->where('class_id', $data['class_id'])
            ->where('subject_id', $data['subject_id']);

        $data['section_id'] === null
            ? $query->whereNull('section_id')
            : $query->where('section_id', $data['section_id']);

        if ($exceptId) $query->where('id', '!=', $exceptId);

        if ($query->exists()) {
            throw ValidationException::withMessages(['subject_id' => 'A schedule for this subject, class, and section already exists in this exam. Edit the existing row instead.']);
        }
    }
}
