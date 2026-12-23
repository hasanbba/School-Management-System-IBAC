<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\SchoolSetting;
use App\Models\Section;
use App\Models\Student;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class StudentManagementController extends Controller
{
    private const STUDENT_FIELDS = [
        'student_id', 'name', 'name_bangla', 'gender', 'date_of_birth', 'birth_certificate_no', 'blood_group',
        'religion', 'admission_date', 'class_id', 'section_id', 'academic_year_id', 'roll_no', 'status',
        'permanent_village', 'permanent_post_office', 'permanent_thana', 'permanent_district', 'current_house',
        'current_road', 'current_ward', 'current_thana', 'current_district', 'previous_school', 'previous_class',
    ];

    private const GUARDIAN_FIELDS = [
        'father_name', 'father_phone', 'mother_name', 'mother_phone', 'guardian_name', 'relation', 'guardian_phone',
        'address', 'occupation', 'father_name_bangla', 'mother_name_bangla', 'father_name_english',
        'mother_name_english', 'father_profession', 'father_office_address', 'mother_profession',
        'mother_office_address', 'signature_date',
    ];

    public function filterOptions()
    {
        $sectionEnabled = SchoolSetting::query()->value('section_enabled') ?? true;

        return response()->json([
            'classes' => SchoolClass::query()->orderBy('name')->get(['id', 'name']),
            'sections' => $sectionEnabled ? Section::query()->orderBy('name')->get(['id', 'name', 'class_id']) : [],
            'section_enabled' => (bool) $sectionEnabled,
            'years' => AcademicYear::query()->orderByDesc('id')->get(['id', 'name']),
        ]);
    }

    private function filteredQuery(Request $request, bool $trashed = false)
    {
        $query = $trashed ? Student::onlyTrashed() : Student::query();

        if ($request->filled('search')) {
            $search = trim((string) $request->query('search'));
            $query->where(function ($where) use ($search) {
                $where->where('name', 'like', "%{$search}%")
                    ->orWhere('name_bangla', 'like', "%{$search}%")
                    ->orWhere('student_id', 'like', "%{$search}%")
                    ->orWhere('roll_no', 'like', "%{$search}%")
                    ->orWhereHas('guardian', function ($guardian) use ($search) {
                        $guardian->where('father_name', 'like', "%{$search}%")
                            ->orWhere('mother_name', 'like', "%{$search}%")
                            ->orWhere('guardian_name', 'like', "%{$search}%")
                            ->orWhere('guardian_phone', 'like', "%{$search}%");
                    });
            });
        }

        foreach (['class_id', 'section_id', 'academic_year_id', 'status'] as $field) {
            if ($request->filled($field)) {
                $query->where($field, $request->query($field));
            }
        }

        $sortable = ['id', 'name', 'student_id', 'roll_no', 'class_id', 'academic_year_id', 'status'];
        $sortBy = $request->query('sort_by', 'id');
        $direction = $request->query('sort_direction') === 'asc' ? 'asc' : 'desc';

        return $query->with(['schoolClass', 'section', 'guardian'])->orderBy(in_array($sortBy, $sortable, true) ? $sortBy : 'id', $direction);
    }

    public function export(Request $request)
    {
        $trashed = $request->boolean('trashed');
        $query = $this->filteredQuery($request, $trashed);
        $studentFields = self::STUDENT_FIELDS;
        $guardianFields = self::GUARDIAN_FIELDS;

        return response()->streamDownload(function () use ($query, $studentFields, $guardianFields) {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");
            $headers = [...$studentFields, ...array_map(fn ($field) => 'guardian__'.$field, $guardianFields)];
            fputcsv($output, $headers);

            $query->chunk(500, function ($students) use ($output, $studentFields, $guardianFields) {
                foreach ($students as $student) {
                    $row = [];
                    foreach ($studentFields as $field) {
                        $row[] = $student->{$field};
                    }
                    foreach ($guardianFields as $field) {
                        $row[] = $student->guardian?->{$field};
                    }
                    fputcsv($output, $row);
                }
            });

            fclose($output);
        }, $trashed ? 'students-trash.csv' : 'students.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function restore(Request $request, int $id)
    {
        $student = Student::onlyTrashed()->findOrFail($id);
        $student->restore();

        return response()->json(['ok' => true, 'restored' => 1]);
    }

    public function restoreMany(Request $request)
    {
        $validated = $request->validate(['ids' => 'required|array|min:1', 'ids.*' => 'integer|distinct']);
        $students = Student::onlyTrashed()->whereIn('id', $validated['ids'])->get();
        DB::transaction(fn () => $students->each(fn (Student $student) => $student->restore()));

        return response()->json(['ok' => true, 'restored' => $students->count()]);
    }

    public function destroy(int $id): JsonResponse
    {
        Student::query()->findOrFail($id)->delete();

        return response()->json(['ok' => true, 'deleted' => 1]);
    }

    public function destroyMany(Request $request): JsonResponse
    {
        $validated = $request->validate(['ids' => 'required|array|min:1', 'ids.*' => 'integer|distinct']);
        $students = Student::query()->whereIn('id', $validated['ids'])->get();
        DB::transaction(fn () => $students->each(fn (Student $student) => $student->delete()));

        return response()->json(['ok' => true, 'deleted' => $students->count()]);
    }

    public function import(Request $request)
    {
        $request->validate(['file' => 'required|file|mimes:csv,txt|max:10240']);
        $stream = fopen($request->file('file')->getRealPath(), 'r');
        $headers = fgetcsv($stream);

        if (! is_array($headers) || count($headers) === 0) {
            fclose($stream);

            return response()->json(['message' => 'The CSV file is empty or has no header row.'], 422);
        }

        $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $headers[0]);
        $headers = array_map(fn ($header) => strtolower(trim((string) $header)), $headers);
        $allowedHeaders = [...self::STUDENT_FIELDS, ...array_map(fn ($field) => 'guardian__'.$field, self::GUARDIAN_FIELDS)];
        $unknownHeaders = array_values(array_diff($headers, $allowedHeaders));

        if ($unknownHeaders || ! in_array('name', $headers, true) || ! in_array('class_id', $headers, true)) {
            fclose($stream);
            $message = $unknownHeaders
                ? 'Unsupported CSV column(s): '.implode(', ', $unknownHeaders)
                : 'CSV headers must include name and class_id.';

            return response()->json(['message' => $message], 422);
        }

        $rows = [];
        $errors = [];
        $seenStudentIds = [];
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
            $student = [];
            foreach (self::STUDENT_FIELDS as $field) {
                if (array_key_exists($field, $raw)) {
                    $student[$field] = trim((string) $raw[$field]) === '' ? null : trim((string) $raw[$field]);
                }
            }
            $student['status'] = ($student['status'] ?? null) ?: 'active';
            if (empty($student['student_id'])) {
                unset($student['student_id']);
            } elseif (isset($seenStudentIds[$student['student_id']])) {
                $errors[] = ['row' => $line, 'message' => 'Duplicate student_id in this CSV file.'];

                continue;
            } else {
                $seenStudentIds[$student['student_id']] = true;
            }

            $validator = Validator::make($student, [
                'student_id' => 'nullable|string|max:255|unique:students,student_id',
                'name' => 'required|string|max:255',
                'name_bangla' => 'nullable|string|max:255',
                'gender' => 'nullable|string|max:50',
                'date_of_birth' => 'nullable|date',
                'birth_certificate_no' => 'nullable|string|max:255',
                'blood_group' => 'nullable|string|max:20',
                'religion' => 'nullable|string|max:100',
                'admission_date' => 'nullable|date',
                'class_id' => 'required|integer|exists:school_classes,id',
                'section_id' => 'nullable|integer|exists:sections,id',
                'academic_year_id' => 'nullable|integer|exists:academic_years,id',
                'roll_no' => 'nullable|string|max:50',
                'status' => 'required|in:active,inactive',
            ]);

            if ($validator->fails()) {
                $errors[] = ['row' => $line, 'message' => implode(' ', $validator->errors()->all())];

                continue;
            }

            $guardian = [];
            foreach (self::GUARDIAN_FIELDS as $field) {
                $header = 'guardian__'.$field;
                if (array_key_exists($header, $raw)) {
                    $guardian[$field] = trim((string) $raw[$header]) === '' ? null : trim((string) $raw[$header]);
                }
            }
            $rows[] = ['student' => $student, 'guardian' => $guardian];

            if (count($rows) + count($errors) > 1000) {
                $errors[] = ['row' => $line, 'message' => 'A maximum of 1,000 students can be imported at one time.'];
                break;
            }
        }

        fclose($stream);

        if (! $rows && ! $errors) {
            return response()->json(['message' => 'The CSV file does not contain any student rows.'], 422);
        }

        if ($errors) {
            return response()->json(['message' => 'Import stopped. Fix the listed rows and upload the CSV again.', 'errors' => $errors], 422);
        }

        DB::transaction(function () use ($rows) {
            foreach ($rows as $row) {
                $student = Student::create($row['student']);
                if (array_filter($row['guardian'], fn ($value) => $value !== null)) {
                    $student->guardian()->create($row['guardian']);
                }
            }
        });

        return response()->json(['ok' => true, 'imported' => count($rows)]);
    }
}

