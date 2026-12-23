<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ExamSubjectSetting;
use App\Models\Mark;
use App\Models\Student;
use App\Models\Subject;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class MarkManagementController extends Controller
{
    private const CSV_FIELDS = [
        'exam_id',
        'exam_name',
        'student_id',
        'student_name',
        'class_id',
        'class_name',
        'subject_id',
        'subject_name',
        'full_mark',
        'obtained_mark',
        'remarks',
    ];

    private const REQUIRED_CSV_FIELDS = ['exam_id', 'student_id', 'subject_id', 'full_mark', 'obtained_mark'];

    public function storeMany(Request $request): JsonResponse
    {
        if ($request->filled('subject_id')) {
            $legacySubjectId = $request->input('subject_id');
            $request->merge(['marks' => collect($request->input('marks', []))->map(function ($row) use ($legacySubjectId) {
                if (is_array($row) && empty($row['subject_id'])) {
                    $row['subject_id'] = $legacySubjectId;
                }

                return $row;
            })->all()]);
        }

        $validator = Validator::make($request->all(), [
            'exam_id' => 'required|integer|exists:exams,id',
            'class_id' => 'required|integer|exists:school_classes,id',
            'marks' => 'required|array|min:1|max:10000',
            'marks.*.student_id' => ['required', 'integer', Rule::exists('students', 'id')->whereNull('deleted_at')],
            'marks.*.subject_id' => 'required|integer|exists:subjects,id',
            'marks.*.obtained_mark' => 'required|numeric|min:0|max:999999.99',
            'marks.*.remarks' => 'nullable|string|max:2000',
        ]);
        $validator->after(function ($validator) use ($request): void {
            $pairs = [];
            foreach ($request->input('marks', []) as $index => $row) {
                if (! is_array($row)) {
                    continue;
                }
                $subjectId = $row['subject_id'] ?? $request->input('subject_id');
                if (! empty($row['student_id']) && ! empty($subjectId)) {
                    $key = $row['student_id'].':'.$subjectId;
                    if (isset($pairs[$key])) {
                        $validator->errors()->add("marks.$index.subject_id", 'A student subject pair can only be saved once per request.');
                    }
                    $pairs[$key] = true;
                }
                if (! empty($row['student_id']) && ! Student::query()
                    ->whereKey($row['student_id'])
                    ->where('class_id', $request->input('class_id'))
                    ->exists()) {
                    $validator->errors()->add("marks.$index.student_id", 'The student does not belong to the selected class.');
                }
                if (! empty($subjectId) && ! empty($request->input('class_id')) && ! Subject::query()
                    ->whereKey($subjectId)
                    ->whereHas('classes', fn ($classes) => $classes->whereKey($request->input('class_id')))
                    ->exists()) {
                    $validator->errors()->add("marks.$index.subject_id", 'This subject is not assigned to the selected class.');
                }
            }
        });
        $data = $validator->validate();
        $legacySubjectId = $request->input('subject_id');
        $legacyFullMark = $request->input('full_mark');
        $subjectIds = collect($data['marks'])
            ->map(fn (array $row) => (int) ($row['subject_id'] ?? $legacySubjectId))
            ->unique()
            ->values();
        $subjects = Subject::query()->whereIn('id', $subjectIds)->get()->keyBy('id');
        $configuredFullMarks = ExamSubjectSetting::query()
            ->where('exam_id', $data['exam_id'])
            ->whereIn('subject_id', $subjectIds)
            ->pluck('full_mark', 'subject_id');
        $existingFullMarks = Mark::query()
            ->where('exam_id', $data['exam_id'])
            ->whereIn('student_id', collect($data['marks'])->pluck('student_id')->unique())
            ->whereIn('subject_id', $subjectIds)
            ->get(['student_id', 'subject_id', 'full_mark'])
            ->mapWithKeys(fn (Mark $mark) => ["{$mark->student_id}:{$mark->subject_id}" => $mark->full_mark]);
        $validatedRows = [];
        foreach ($data['marks'] as $index => $row) {
            $subjectId = (int) ($row['subject_id'] ?? $legacySubjectId);
            $savedFullMark = $existingFullMarks["{$row['student_id']}:$subjectId"] ?? null;
            $fullMark = $configuredFullMarks[$subjectId] ?? ($legacySubjectId ? $legacyFullMark : $savedFullMark);
            if (! is_numeric($fullMark) || (float) $fullMark <= 0) {
                $validator->errors()->add("marks.$index.subject_id", 'Set a full mark for this exam and subject in School setup first.');

                continue;
            }
            if ((float) $row['obtained_mark'] > (float) $fullMark) {
                $validator->errors()->add("marks.$index.obtained_mark", 'An obtained mark cannot exceed the configured full mark.');

                continue;
            }
            $validatedRows[] = [
                'student_id' => $row['student_id'],
                'subject_id' => $subjectId,
                'full_mark' => $fullMark,
                'obtained_mark' => $row['obtained_mark'],
                'remarks' => $row['remarks'] ?? null,
                'subject_name' => $subjects->get($subjectId)?->name,
            ];
        }
        if ($validator->errors()->isNotEmpty()) {
            return response()->json(['message' => 'The given data was invalid.', 'errors' => $validator->errors()], 422);
        }

        $created = 0;
        $updated = 0;

        DB::transaction(function () use ($data, $validatedRows, &$created, &$updated): void {
            foreach ($validatedRows as $row) {
                $mark = Mark::query()->firstOrNew([
                    'exam_id' => $data['exam_id'],
                    'student_id' => $row['student_id'],
                    'subject_id' => $row['subject_id'],
                ]);
                if ($mark->exists) {
                    $updated++;
                } else {
                    $created++;
                }
                $mark->fill([
                    'full_mark' => $row['full_mark'],
                    'obtained_mark' => $row['obtained_mark'],
                    'subject_name' => $row['subject_name'],
                    'remarks' => $row['remarks'] ?? null,
                ])->save();
            }
        });

        return response()->json(['ok' => true, 'saved' => $created + $updated, 'created' => $created, 'updated' => $updated]);
    }

    public function export(Request $request)
    {
        $query = Mark::query()->with(['exam', 'student.schoolClass', 'subject']);

        if ($request->filled('exam_id')) {
            $query->where('exam_id', $request->integer('exam_id'));
        }
        if ($request->filled('subject_id')) {
            $query->where('subject_id', $request->integer('subject_id'));
        }
        if ($request->filled('class_id')) {
            $classId = $request->integer('class_id');
            $query->whereHas('student', fn ($students) => $students->where('class_id', $classId));
        }
        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($marks) use ($search) {
                $marks->where('subject_name', 'like', "%$search%")
                    ->orWhere('remarks', 'like', "%$search%")
                    ->orWhereHas('student', function ($students) use ($search) {
                        $students->where('name', 'like', "%$search%")
                            ->orWhere('student_id', 'like', "%$search%")
                            ->orWhereHas('schoolClass', fn ($classes) => $classes->where('name', 'like', "%$search%"));
                    })
                    ->orWhereHas('subject', fn ($subjects) => $subjects->where('name', 'like', "%$search%"));
            });
        }

        return response()->streamDownload(function () use ($query) {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, self::CSV_FIELDS);
            $query->orderBy('id')->chunk(500, function ($marks) use ($output) {
                foreach ($marks as $mark) {
                    fputcsv($output, [
                        $mark->exam_id,
                        $mark->exam?->name,
                        $mark->student?->student_id,
                        $mark->student?->name,
                        $mark->student?->class_id,
                        $mark->student?->schoolClass?->name,
                        $mark->subject_id,
                        $mark->subject?->name ?? $mark->subject_name,
                        $mark->full_mark,
                        $mark->obtained_mark,
                        $mark->remarks,
                    ]);
                }
            });
            fclose($output);
        }, 'marks.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function import(Request $request): JsonResponse
    {
        $request->validate(['file' => 'required|file|mimes:csv,txt|max:10240']);
        $stream = fopen($request->file('file')->getRealPath(), 'r');
        $headers = fgetcsv($stream);

        if (! is_array($headers) || ! $headers) {
            fclose($stream);

            return response()->json(['message' => 'CSV is empty or has no header row.'], 422);
        }

        $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $headers[0]);
        $headers = array_map(fn ($header) => strtolower(trim((string) $header)), $headers);
        $unknownHeaders = array_values(array_diff($headers, self::CSV_FIELDS));
        $duplicateHeaders = array_keys(array_filter(array_count_values($headers), fn ($count) => $count > 1));
        $missingHeaders = array_values(array_diff(self::REQUIRED_CSV_FIELDS, $headers));

        if ($unknownHeaders || $duplicateHeaders || $missingHeaders) {
            fclose($stream);
            $issues = [];
            if ($unknownHeaders) {
                $issues[] = 'Unsupported columns: '.implode(', ', $unknownHeaders).'.';
            }
            if ($duplicateHeaders) {
                $issues[] = 'Duplicate columns: '.implode(', ', $duplicateHeaders).'.';
            }
            if ($missingHeaders) {
                $issues[] = 'Required columns missing: '.implode(', ', $missingHeaders).'.';
            }

            return response()->json(['message' => implode(' ', $issues)], 422);
        }

        $rows = [];
        $errors = [];
        $seen = [];
        $line = 1;

        while (($values = fgetcsv($stream)) !== false) {
            $line++;
            if ($values === [null] || (count($values) === 1 && trim((string) $values[0]) === '')) {
                continue;
            }
            if (count($values) !== count($headers)) {
                $errors[] = ['row' => $line, 'message' => 'Column count does not match the CSV header.'];

                continue;
            }

            $raw = array_combine($headers, $values);
            $row = [];
            foreach (self::REQUIRED_CSV_FIELDS as $field) {
                $row[$field] = trim((string) ($raw[$field] ?? ''));
            }
            $row['remarks'] = trim((string) ($raw['remarks'] ?? '')) ?: null;
            $validator = Validator::make($row, [
                'exam_id' => 'required|integer|exists:exams,id',
                'student_id' => 'required|string|max:255',
                'subject_id' => 'required|integer|exists:subjects,id',
                'full_mark' => 'required|numeric|gt:0|max:999999.99',
                'obtained_mark' => 'required|numeric|min:0|lte:full_mark|max:999999.99',
                'remarks' => 'nullable|string|max:2000',
            ]);

            if ($validator->fails()) {
                $errors[] = ['row' => $line, 'message' => implode(' ', $validator->errors()->all())];

                continue;
            }

            $student = Student::query()->where('student_id', $row['student_id'])->first();
            if (! $student && ctype_digit($row['student_id'])) {
                $student = Student::query()->find((int) $row['student_id']);
            }
            if (! $student) {
                $errors[] = ['row' => $line, 'message' => 'Student ID was not found or the student is inactive.'];

                continue;
            }
            if (! Subject::query()->whereKey($row['subject_id'])->whereHas('classes', fn ($classes) => $classes->whereKey($student->class_id))->exists()) {
                $errors[] = ['row' => $line, 'message' => 'The subject is not assigned to the student\'s class.'];

                continue;
            }
            $row['student_id'] = $student->id;

            $key = implode(':', [$row['exam_id'], $row['student_id'], $row['subject_id']]);
            if (isset($seen[$key]) || Mark::query()
                ->where('exam_id', $row['exam_id'])
                ->where('student_id', $row['student_id'])
                ->where('subject_id', $row['subject_id'])
                ->exists()) {
                $errors[] = ['row' => $line, 'message' => 'A mark already exists for this exam, student and subject.'];

                continue;
            }

            $seen[$key] = true;
            $row['subject_name'] = Subject::query()->find($row['subject_id'])->name;
            $rows[] = $row;

            if (count($rows) + count($errors) > 1000) {
                $errors[] = ['row' => $line, 'message' => 'A maximum of 1,000 marks can be imported at one time.'];
                break;
            }
        }

        fclose($stream);

        if (! $rows && ! $errors) {
            return response()->json(['message' => 'CSV has no mark rows to import.'], 422);
        }
        if ($errors) {
            return response()->json(['message' => 'Import stopped. Fix the listed rows and upload the CSV again.', 'errors' => $errors], 422);
        }

        DB::transaction(function () use ($rows) {
            foreach ($rows as $row) {
                Mark::query()->create($row);
            }
        });

        return response()->json(['ok' => true, 'imported' => count($rows)]);
    }
}
