<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\ClassRoutine;
use App\Models\Exam;
use App\Models\FeeCollection;
use App\Models\FeeStructure;
use App\Models\Guardian;
use App\Models\Mark;
use App\Models\Notice;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeacherAttendance;
use App\Models\Transaction;
use App\Models\User;
use App\Support\ActivityLogger;
use App\Support\ImageStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class GenericController extends Controller
{
    private $map = [
        'academic-years' => AcademicYear::class,
        'classes' => SchoolClass::class,
        'sections' => Section::class,
        'subjects' => Subject::class,
        'teachers' => Teacher::class,
        'students' => Student::class,
        'guardians' => Guardian::class,
        'routines' => ClassRoutine::class,
        'attendances' => Attendance::class,
        'teacher-attendances' => TeacherAttendance::class,
        'exams' => Exam::class,
        'marks' => Mark::class,
        'fee-structures' => FeeStructure::class,
        'fee-collections' => FeeCollection::class,
        'transactions' => Transaction::class,
        'notices' => Notice::class,
    ];

    private function handleUpload(Request $request, $data)
    {
        if ($request->hasFile('photo')) {
            $data['photo'] = ImageStorage::storeAsWebp($request->file('photo'), 'photos', 'public', 1600);
        } else {
            unset($data['photo']);
        }

        return $data;
    }

    private function validateMarkPayload(Request $request, ?Mark $existingMark = null): array
    {
        $examId = $request->input('exam_id');
        $studentId = $request->input('student_id');
        $subjectId = $request->input('subject_id');
        $identityChanged = ! $existingMark
            || (int) $examId !== (int) $existingMark->exam_id
            || (int) $studentId !== (int) $existingMark->student_id
            || (int) $subjectId !== (int) $existingMark->subject_id;
        $subjectRules = ['required', 'integer', Rule::exists('subjects', 'id')];

        if ($identityChanged) {
            $uniqueRule = Rule::unique('marks', 'subject_id')
                ->where(fn ($query) => $query->where('exam_id', $examId)->where('student_id', $studentId));
            if ($existingMark) {
                $uniqueRule->ignore($existingMark->id);
            }
            $subjectRules[] = $uniqueRule;
        }

        $data = $request->validate([
            'exam_id' => 'required|integer|exists:exams,id',
            'student_id' => 'required|integer|exists:students,id',
            'subject_id' => $subjectRules,
            'full_mark' => 'required|numeric|gt:0|max:999999.99',
            'obtained_mark' => 'required|numeric|min:0|lte:full_mark|max:999999.99',
            'remarks' => 'nullable|string',
        ]);

        $classId = Student::query()->whereKey($data['student_id'])->value('class_id');
        if (! $classId) {
            throw ValidationException::withMessages(['student_id' => 'The student must be assigned to a class before marks can be saved.']);
        }
        $this->ensureSubjectAssignedToClass((int) $data['subject_id'], (int) $classId);

        return $data;
    }

    private function ensureSubjectAssignedToClass(int $subjectId, int $classId, string $field = 'subject_id'): void
    {
        $assigned = Subject::query()
            ->whereKey($subjectId)
            ->whereHas('classes', fn ($classes) => $classes->whereKey($classId))
            ->exists();

        if (! $assigned) {
            throw ValidationException::withMessages([$field => 'This subject is not assigned to the selected class.']);
        }
    }

    private function validateSubjectPayload(Request $request, bool $updating = false): array
    {
        return $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:255',
            'academic_year_id' => 'nullable|integer|exists:academic_years,id',
            'class_ids' => [$updating ? 'sometimes' : 'required', 'array', 'min:1'],
            'class_ids.*' => ['required', 'integer', 'distinct', 'exists:school_classes,id'],
        ]);
    }

    private function validateRoutinePayload(Request $request, ?ClassRoutine $existing = null): array
    {
        $data = $request->validate([
            'academic_year_id' => 'nullable|integer|exists:academic_years,id',
            'class_id' => 'required|integer|exists:school_classes,id',
            'section_id' => ['nullable', 'integer', Rule::exists('sections', 'id')->where(fn ($query) => $query->where('class_id', $request->input('class_id')))],
            'subject_id' => 'nullable|integer|exists:subjects,id',
            'teacher_id' => 'nullable|integer|exists:teachers,id',
            'day_of_week' => 'required|string|in:Saturday,Sunday,Monday,Tuesday,Wednesday,Thursday',
            'start_time' => 'required|date_format:H:i,H:i:s',
            'end_time' => 'required|date_format:H:i,H:i:s|after:start_time',
            'room_no' => 'nullable|string|max:255',
        ]);

        if (! empty($data['subject_id'])) {
            $this->ensureSubjectAssignedToClass((int) $data['subject_id'], (int) $data['class_id']);
        }

        $data['start_time'] = Carbon::parse($data['start_time'])->format('H:i:s');
        $data['end_time'] = Carbon::parse($data['end_time'])->format('H:i:s');
        if (! $existing || $this->routineScheduleChanged($existing, $data)) {
            $this->ensureRoutineHasNoOverlap($data, $existing);
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function routineScheduleChanged(ClassRoutine $existing, array $data): bool
    {
        foreach (['class_id', 'section_id', 'teacher_id', 'day_of_week', 'start_time', 'end_time', 'room_no'] as $field) {
            $old = $field === 'start_time' || $field === 'end_time'
                ? Carbon::parse((string) $existing->{$field})->format('H:i:s')
                : $existing->{$field};
            if ((string) ($data[$field] ?? '') !== (string) ($old ?? '')) {
                return true;
            }
        }

        return false;
    }

    /**
     * Reject a routine that overlaps another one for the same teacher, class (or section) or room on the same day.
     *
     * @param  array<string, mixed>  $data
     */
    private function ensureRoutineHasNoOverlap(array $data, ?ClassRoutine $existing): void
    {
        $overlapping = fn () => ClassRoutine::query()
            ->with(['schoolClass:id,name', 'teacher:id,name'])
            ->where('day_of_week', $data['day_of_week'])
            ->where('start_time', '<', $data['end_time'])
            ->where('end_time', '>', $data['start_time'])
            ->when($existing, fn ($query) => $query->whereKeyNot($existing->id));
        $describe = fn (ClassRoutine $routine): string => $routine->day_of_week.' '
            .Carbon::parse($routine->start_time)->format('H:i').'–'.Carbon::parse($routine->end_time)->format('H:i');
        $errors = [];

        if (! empty($data['teacher_id'])) {
            $clash = $overlapping()->where('teacher_id', $data['teacher_id'])->first();
            if ($clash) {
                $errors['teacher_id'] = ($clash->teacher?->name ?? 'This teacher').' is already teaching '.($clash->schoolClass?->name ?? 'another class').' on '.$describe($clash).'.';
            }
        }

        $clash = $overlapping()
            ->where('class_id', $data['class_id'])
            ->when(! empty($data['section_id']), fn ($query) => $query->where(fn ($sections) => $sections->whereNull('section_id')->orWhere('section_id', $data['section_id'])))
            ->first();
        if ($clash) {
            $errors['start_time'] = ($clash->schoolClass?->name ?? 'This class').' already has a period on '.$describe($clash).'.';
        }

        if (! empty($data['room_no'])) {
            $clash = $overlapping()->where('room_no', $data['room_no'])->first();
            if ($clash) {
                $errors['room_no'] = 'Room '.$data['room_no'].' is already used by '.($clash->schoolClass?->name ?? 'another class').' on '.$describe($clash).'.';
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    public function index(Request $request, $resource)
    {
        $model = $this->map[$resource] ?? null;
        if (! $model) {
            return response()->json(['error' => 'not found'], 404);
        }
        $q = $model::query();
        if ($resource === 'subjects') {
            $q->with('classes:id,name');
            if ($request->filled('class_id')) {
                $q->whereHas('classes', fn ($classes) => $classes->whereKey($request->integer('class_id')));
            }
        }
        if ($resource === 'students' && ($request->boolean('trash') || $request->boolean('trashed'))) {
            $q = $model::onlyTrashed();
        }
        if ($resource === 'transactions' && $request->boolean('trash')) {
            $q = $model::onlyTrashed();
        }
        $attendanceTrashReady = $resource === 'attendances'
            && Schema::hasColumn('attendances', 'deleted_at');
        if ($resource === 'attendances') {
            if ($request->boolean('trash') && ! $attendanceTrashReady) {
                return response()->json(['message' => 'Student attendance trash is unavailable until its soft-delete migration is applied.'], 409);
            }
            if ($attendanceTrashReady) {
                $request->boolean('trash') ? $q->whereNotNull('deleted_at') : $q->whereNull('deleted_at');
            }
        }
        $teacherAttendanceTrashReady = $resource === 'teacher-attendances'
            && Schema::hasColumn('teacher_attendances', 'deleted_at');
        if ($resource === 'teacher-attendances') {
            if ($request->boolean('trash') && ! $teacherAttendanceTrashReady) {
                return response()->json(['message' => 'Teacher attendance trash is unavailable until its soft-delete migration is applied.'], 409);
            }
            if ($teacherAttendanceTrashReady) {
                $request->boolean('trash') ? $q->whereNotNull('deleted_at') : $q->whereNull('deleted_at');
            }
        }
        if ($request->search) {
            $cols = Schema::getColumnListing((new $model)->getTable());
            $q->where(function ($w) use ($cols, $request) {
                foreach ($cols as $c) {
                    if (in_array($c, ['created_at', 'updated_at'])) {
                        continue;
                    } $w->orWhere($c, 'like', '%'.$request->search.'%');
                }
            });
        }
        foreach (['class_id', 'academic_year_id', 'section_id', 'day_of_week', 'exam_id', 'teacher_id', 'student_id', 'subject_id', 'type', 'status'] as $f) {
            if ($resource === 'subjects' && $f === 'class_id') {
                continue;
            }
            if ($request->filled($f)) {
                if ($resource === 'marks' && $f === 'class_id') {
                    $q->whereHas('student', fn ($students) => $students->where('class_id', $request->integer('class_id')));
                } else {
                    $q->where($f, $request->$f);
                }
            }
        }
        if (in_array($resource, ['attendances', 'teacher-attendances'], true) && $request->filled('date')) {
            $q->whereDate('date', $request->date);
        }
        if ($resource === 'students') {
            $q->with(['schoolClass', 'section', 'guardian']);
        }
        if ($resource === 'sections') {
            $q->with(['schoolClass']);
        }
        if ($resource === 'routines') {
            $q->with(['schoolClass', 'subject', 'teacher:id,name']);
        }
        if ($resource === 'fee-collections') {
            $q->with(['student']);
        }
        if ($resource === 'marks') {
            $q->with(['student.schoolClass', 'subject']);
        }
        if ($resource === 'attendances') {
            $q->with(['student.schoolClass', 'student.section']);
        }
        if ($resource === 'teacher-attendances') {
            $q->with(['teacher']);
        }
        // sorting
        $order = $request->sort_by ?? 'latest';
        if ($order == 'oldest') {
            $q->oldest();
        } else {
            $q->latest();
        }
        $per = min((int) $request->per_page, 100);

        $page = $q->paginate($per ?: 20);
        if (in_array($resource, ['attendances', 'teacher-attendances'], true)) {
            $payload = $page->toArray();
            $payload['soft_delete_ready'] = $resource === 'attendances'
                ? $attendanceTrashReady
                : $teacherAttendanceTrashReady;

            return response()->json($payload);
        }

        return response()->json($page);
    }

    public function trash($resource)
    {
        $model = $this->map[$resource] ?? null;
        if (! method_exists($model, 'withTrashed')) {
            return response()->json(['error' => 'soft delete not enabled'], 404);
        }

        return response()->json($model::onlyTrashed()->latest()->paginate(20));
    }

    public function restore(Request $request, $resource)
    {
        if ($resource === 'transactions') {
            $validated = $request->validate([
                'ids' => 'required|array|min:1',
                'ids.*' => 'required|integer|distinct|exists:transactions,id',
            ]);
            $trashed = Transaction::onlyTrashed()->whereIn('id', $validated['ids'])->get();
            $restored = Transaction::onlyTrashed()->whereIn('id', $validated['ids'])->restore();
            foreach ($trashed as $transaction) {
                $old = $transaction->getAttributes();
                $old['deleted_at'] = $transaction->deleted_at?->toISOString();
                ActivityLogger::recordSnapshot('restored', 'Transaction', $transaction->id, $transaction->title, ['old' => $old, 'new' => ['deleted_at' => null]]);
            }

            return response()->json(['ok' => true, 'restored' => $restored]);
        }
        if (in_array($resource, ['attendances', 'teacher-attendances'], true)) {
            $table = $resource === 'attendances' ? 'attendances' : 'teacher_attendances';
            $label = $resource === 'attendances' ? 'Student' : 'Teacher';
            if (! Schema::hasColumn($table, 'deleted_at')) {
                return response()->json(['message' => "$label attendance restore is unavailable until its soft-delete migration is applied."], 409);
            }
            $validated = $request->validate([
                'ids' => 'required|array|min:1',
                'ids.*' => 'required|integer|distinct',
            ]);
            $modelClass = $resource === 'attendances' ? Attendance::class : TeacherAttendance::class;
            $trashed = DB::table($table)->whereIn('id', $validated['ids'])->whereNotNull('deleted_at')->get();
            $restored = DB::table($table)
                ->whereIn('id', $validated['ids'])
                ->whereNotNull('deleted_at')
                ->update(['deleted_at' => null, 'updated_at' => now()]);
            foreach ($trashed as $record) {
                $old = (array) $record;
                $old['deleted_at'] = $record->deleted_at;
                $type = class_basename($modelClass);
                ActivityLogger::recordSnapshot('restored', $type, $record->id, null, ['old' => $old, 'new' => ['deleted_at' => null]]);
            }

            return response()->json(['ok' => true, 'restored' => $restored]);
        }
        $model = $this->map[$resource] ?? null;
        $ids = $request->input('ids', []);
        $trashed = $model::onlyTrashed()->whereIn('id', $ids)->get();
        $model::onlyTrashed()->whereIn('id', $ids)->restore();
        foreach ($trashed as $record) {
            $old = $record->getAttributes();
            $old['deleted_at'] = $record->deleted_at?->toISOString();
            ActivityLogger::recordSnapshot('restored', class_basename($model), $record->getKey(), $record->name ?? $record->title ?? null, ['old' => $old, 'new' => ['deleted_at' => null]]);
        }

        return response()->json(['ok' => true]);
    }

    public function forceDelete(Request $request, $resource)
    {
        $model = $this->map[$resource] ?? null;
        $ids = $request->input('ids', []);
        $model::onlyTrashed()->whereIn('id', $ids)->forceDelete();

        return response()->json(['ok' => true]);
    }

    public function store(Request $request, $resource)
    {
        $model = $this->map[$resource] ?? null;
        if (! $model) {
            return response()->json(['error' => 'not found'], 404);
        }
        if ($resource === 'fee-collections') {
            $data = $this->validateFeeCollectionPayload($request);
            $data['receipt_no'] ??= 'RCP-'.date('Ymd').'-'.rand(1000, 9999);
            $data['received_by'] = $request->user()?->id;

            return response()->json(FeeCollection::query()->create($data)->load('student'), 201);
        }
        if ($resource === 'transactions') {
            $data = $this->validateTransactionPayload($request);

            return response()->json(Transaction::create($data), 201);
        }
        if ($resource === 'subjects') {
            $data = $this->validateSubjectPayload($request);
            $classIds = $data['class_ids'];
            unset($data['class_ids']);
            $subject = DB::transaction(function () use ($data, $classIds): Subject {
                $subject = Subject::query()->create($data);
                $subject->classes()->sync($classIds);

                return $subject->load('classes:id,name');
            });

            return response()->json($subject, 201);
        }
        if ($resource === 'routines') {
            $data = $this->validateRoutinePayload($request);
            $routine = ClassRoutine::query()->create($data)->load(['schoolClass', 'subject', 'teacher']);

            return response()->json($routine, 201);
        }
        if ($resource === 'attendances') {
            $data = $request->validate([
                'student_id' => 'required|integer|exists:students,id',
                'class_id' => 'nullable|integer|exists:school_classes,id',
                'academic_year_id' => 'nullable|integer|exists:academic_years,id',
                'date' => 'required|date',
                'status' => 'required|string|in:present,absent,late',
            ]);
            $softDeleteReady = Schema::hasColumn('attendances', 'deleted_at');
            $recordQuery = Attendance::query()
                ->where('student_id', $data['student_id'])
                ->whereDate('date', $data['date']);
            $record = $softDeleteReady ? (clone $recordQuery)->whereNull('deleted_at')->first() : $recordQuery->first();
            if (! $record && $softDeleteReady) {
                $record = Attendance::query()
                    ->where('student_id', $data['student_id'])
                    ->whereDate('date', $data['date'])
                    ->whereNotNull('deleted_at')
                    ->first();
            }
            $created = $record === null;
            $record ??= new Attendance;
            if ($softDeleteReady) {
                $record->setAttribute('deleted_at', null);
            }
            $record->fill($data)->save();

            return response()->json($record->load('student'), $created ? 201 : 200);
        }
        if ($resource === 'teacher-attendances') {
            $data = $request->validate([
                'teacher_id' => 'required|integer|exists:teachers,id',
                'date' => 'required|date',
                'status' => 'required|string|in:present,absent,leave',
                'in_time' => 'nullable|date_format:H:i,H:i:s',
                'out_time' => 'nullable|date_format:H:i,H:i:s',
            ]);
            $softDeleteReady = Schema::hasColumn('teacher_attendances', 'deleted_at');
            $recordQuery = TeacherAttendance::query()
                ->where('teacher_id', $data['teacher_id'])
                ->whereDate('date', $data['date']);
            $record = $softDeleteReady ? (clone $recordQuery)->whereNull('deleted_at')->first() : $recordQuery->first();
            if (! $record && $softDeleteReady) {
                $record = TeacherAttendance::query()
                    ->where('teacher_id', $data['teacher_id'])
                    ->whereDate('date', $data['date'])
                    ->whereNotNull('deleted_at')
                    ->first();
            }
            $created = $record === null;
            $record ??= new TeacherAttendance;
            if ($softDeleteReady) {
                $record->setAttribute('deleted_at', null);
            }
            $record->fill($data)->save();

            return response()->json($record->load('teacher'), $created ? 201 : 200);
        }
        if ($resource === 'exams') {
            $data = $request->validate([
                'academic_year_id' => 'nullable|integer|exists:academic_years,id',
                'name' => 'required|string|max:255',
                'start_date' => 'nullable|date',
                'end_date' => 'nullable|date|after_or_equal:start_date',
                'status' => 'sometimes|required|string|max:255',
            ]);
            $exam = Exam::query()->create($data);

            return response()->json($exam, 201);
        }
        if ($resource === 'marks') {
            $data = $this->validateMarkPayload($request);
            $data['subject_name'] = Subject::query()->findOrFail($data['subject_id'])->name;
            $mark = Mark::query()->create($data)->load(['student.schoolClass', 'subject']);

            return response()->json($mark, 201);
        }
        if ($resource === 'students') {
            $this->validateStudentPayload($request);
        }
        if ($resource === 'teachers') {
            $this->validateTeacherPayload($request);
        }
        if ($resource === 'notices') {
            $this->validateNoticePayload($request);
        }
        if ($resource === 'academic-years') {
            $this->validateAcademicYearPayload($request);
        }
        if ($resource === 'classes') {
            $this->validateClassPayload($request);
        }
        if ($resource === 'sections') {
            $this->validateSectionPayload($request);
        }
        $data = $request->all();
        $guardian = $data['guardian'] ?? null;
        unset($data['guardian'], $data['login_password']);
        if ($resource === 'students' && empty($data['student_id'])) {
            unset($data['student_id']);
        }
        if (in_array($resource, ['students', 'teachers'], true) && $request->hasFile('photo')) {
            $request->validate(['photo' => 'image|mimes:jpg,jpeg,png,webp|max:5120']);
        }
        if (in_array($resource, ['students', 'teachers'], true)) {
            unset($data['user_id'], $data['promoted_from_id']);
        }
        if ($resource === 'fee-collections' && empty($data['receipt_no'])) {
            $data['receipt_no'] = 'RCP-'.date('Ymd').'-'.rand(1000, 9999);
        }
        $data = $this->handleUpload($request, $data);
        foreach ($data as $k => $v) {
            if ($v === '') {
                $data[$k] = null;
            }
        }
        $obj = $model::create($data);
        if ($resource === 'teachers' && $request->filled('login_password')) {
            $this->provisionTeacherLogin($obj, (string) $request->input('login_password'));
        }
        if ($resource === 'students' && $guardian) {
            if (is_string($guardian)) {
                $guardian = json_decode($guardian, true);
            }
            if (is_array($guardian)) {
                $obj->guardian()->create($guardian);
            }
        }
        if ($resource === 'students') {
            $obj->load(['schoolClass', 'section', 'guardian']);
        }
        if ($resource === 'subjects') {
            $obj->load('classes:id,name');
        }

        return response()->json($obj, 201);
    }

    public function show($resource, $id)
    {
        $model = $this->map[$resource] ?? null;
        $query = $model::query();
        if (in_array($resource, ['attendances', 'teacher-attendances'], true)) {
            $table = $resource === 'attendances' ? 'attendances' : 'teacher_attendances';
            if (Schema::hasColumn($table, 'deleted_at')) {
                $query->whereNull('deleted_at');
            }
        }
        $obj = $query->findOrFail($id);
        if ($resource === 'students') {
            $obj->load(['schoolClass', 'section', 'guardian']);
        }
        if ($resource === 'routines') {
            $obj->load(['schoolClass', 'subject', 'teacher:id,name']);
        }

        return response()->json($obj);
    }

    public function update(Request $request, $resource, $id)
    {
        $model = $this->map[$resource] ?? null;
        $query = $model::query();
        if (in_array($resource, ['attendances', 'teacher-attendances'], true)) {
            $table = $resource === 'attendances' ? 'attendances' : 'teacher_attendances';
            if (Schema::hasColumn($table, 'deleted_at')) {
                $query->whereNull('deleted_at');
            }
        }
        $obj = $query->findOrFail($id);
        if ($resource === 'subjects') {
            $data = $this->validateSubjectPayload($request, true);
            $classIds = $data['class_ids'] ?? null;
            unset($data['class_ids']);
            DB::transaction(function () use ($obj, $data, $classIds): void {
                $obj->fill($data)->save();
                if ($classIds !== null) {
                    $obj->classes()->sync($classIds);
                }
            });

            return response()->json($obj->load('classes:id,name'));
        }
        if ($resource === 'routines') {
            $data = $this->validateRoutinePayload($request, $obj);
            $obj->fill($data)->save();

            return response()->json($obj->load(['schoolClass', 'subject', 'teacher']));
        }
        if ($resource === 'fee-collections') {
            $data = $this->validateFeeCollectionPayload($request, $obj);
            $obj->fill($data)->save();

            return response()->json($obj->load('student'));
        }
        if ($resource === 'transactions') {
            $data = $this->validateTransactionPayload($request);
            $obj->fill($data)->save();

            return response()->json($obj);
        }
        if ($resource === 'exams') {
            $data = $request->validate([
                'academic_year_id' => 'nullable|integer|exists:academic_years,id',
                'name' => 'required|string|max:255',
                'start_date' => 'nullable|date',
                'end_date' => 'nullable|date|after_or_equal:start_date',
                'status' => 'sometimes|required|string|max:255',
            ]);
            $obj->fill($data)->save();

            return response()->json($obj);
        }
        if ($resource === 'marks') {
            $data = $this->validateMarkPayload($request, $obj);
            $data['subject_name'] = Subject::query()->findOrFail($data['subject_id'])->name;
            $obj->fill($data)->save();

            return response()->json($obj->load(['student.schoolClass', 'subject']));
        }
        if ($resource === 'attendances') {
            $data = $request->validate([
                'student_id' => [
                    'required',
                    'integer',
                    'exists:students,id',
                    Rule::unique('attendances', 'student_id')
                        ->where(fn ($builder) => $builder->where('date', $request->input('date')))
                        ->ignore($id),
                ],
                'class_id' => 'nullable|integer|exists:school_classes,id',
                'academic_year_id' => 'nullable|integer|exists:academic_years,id',
                'date' => 'required|date',
                'status' => 'required|string|in:present,absent,late',
            ]);
            $obj->fill($data)->save();

            return response()->json($obj->load('student'));
        }
        if ($resource === 'teacher-attendances') {
            $data = $request->validate([
                'teacher_id' => [
                    'required',
                    'integer',
                    'exists:teachers,id',
                    Rule::unique('teacher_attendances', 'teacher_id')
                        ->where(fn ($builder) => $builder->where('date', $request->input('date')))
                        ->ignore($id),
                ],
                'date' => 'required|date',
                'status' => 'required|string|in:present,absent,leave',
                'in_time' => 'nullable|date_format:H:i,H:i:s',
                'out_time' => 'nullable|date_format:H:i,H:i:s',
            ]);
            $obj->fill($data)->save();

            return response()->json($obj->load('teacher'));
        }
        if ($resource === 'students') {
            $this->validateStudentPayload($request, $obj);
        }
        if ($resource === 'teachers') {
            $this->validateTeacherPayload($request, $obj);
        }
        if ($resource === 'notices') {
            $this->validateNoticePayload($request, $obj);
        }
        if ($resource === 'academic-years') {
            $this->validateAcademicYearPayload($request, $obj);
        }
        if ($resource === 'classes') {
            $this->validateClassPayload($request, $obj);
        }
        if ($resource === 'sections') {
            $this->validateSectionPayload($request, $obj);
        }
        $data = $request->all();
        $guardian = $data['guardian'] ?? null;
        unset($data['guardian'], $data['login_password']);
        if (in_array($resource, ['students', 'teachers'], true) && $request->hasFile('photo')) {
            $request->validate(['photo' => 'image|mimes:jpg,jpeg,png,webp|max:5120']);
        }
        if (in_array($resource, ['students', 'teachers'], true)) {
            unset($data['user_id'], $data['promoted_from_id']);
        }
        if (isset($data['student_id']) && empty($data['student_id'])) {
            unset($data['student_id']);
        }
        $data = $this->handleUpload($request, $data);
        foreach ($data as $k => $v) {
            if ($v === '') {
                $data[$k] = null;
            }
        }
        $obj->update($data);
        if ($resource === 'teachers' && $request->filled('login_password')) {
            $this->provisionTeacherLogin($obj, (string) $request->input('login_password'));
        }
        if ($resource === 'students' && $guardian) {
            if (is_string($guardian)) {
                $guardian = json_decode($guardian, true);
            }
            if (is_array($guardian)) {
                $obj->guardian()->updateOrCreate(['student_id' => $obj->id], $guardian);
            }
        }
        if ($resource === 'students') {
            $obj->load(['schoolClass', 'section', 'guardian']);
        }

        return response()->json($obj);
    }

    public function destroy($resource, $id)
    {
        $model = $this->map[$resource] ?? null;
        if ($resource === 'teacher-attendances') {
            if (! Schema::hasColumn('teacher_attendances', 'deleted_at')) {
                return response()->json(['message' => 'Teacher attendance soft delete is unavailable until its soft-delete migration is applied.'], 409);
            }
            $record = TeacherAttendance::query()->whereNull('deleted_at')->findOrFail($id);
            $old = $record->getAttributes();
            $deletedAt = now();
            $record->setAttribute('deleted_at', $deletedAt);
            $record->save();
            ActivityLogger::recordSnapshot('deleted', 'TeacherAttendance', $record->id, null, ['old' => $old, 'new' => ['deleted_at' => $deletedAt->toISOString()]]);

            return response()->json(['ok' => true, 'deleted' => true]);
        }
        if ($resource === 'attendances') {
            if (! Schema::hasColumn('attendances', 'deleted_at')) {
                return response()->json(['message' => 'Student attendance soft delete is unavailable until its soft-delete migration is applied.'], 409);
            }
            $record = Attendance::query()->whereNull('deleted_at')->findOrFail($id);
            $old = $record->getAttributes();
            $deletedAt = now();
            $record->setAttribute('deleted_at', $deletedAt);
            $record->save();
            ActivityLogger::recordSnapshot('deleted', 'Attendance', $record->id, null, ['old' => $old, 'new' => ['deleted_at' => $deletedAt->toISOString()]]);

            return response()->json(['ok' => true, 'deleted' => true]);
        }
        $model::findOrFail($id)->delete();

        return response()->json(['ok' => true]);
    }

    private function validateTransactionPayload(Request $request): array
    {
        return $request->validate([
            'type' => ['required', 'string', Rule::in(['income', 'expense'])],
            'category' => [
                'required',
                'string',
                'max:100',
                Rule::exists('transaction_categories', 'name')->where(fn ($query) => $query
                    ->where('type', $request->input('type'))
                    ->where('is_active', true)),
            ],
            'title' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999.99'],
            'date' => ['required', 'date'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);
    }

    private function validateFeeCollectionPayload(Request $request, ?FeeCollection $existing = null): array
    {
        $months = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
        $amount = ['numeric', 'min:0', 'max:9999999999.99'];
        $required = $existing ? 'sometimes' : 'required';
        $data = $request->validate([
            'student_id' => [$required, 'integer', 'exists:students,id'],
            'academic_year_id' => ['nullable', 'integer', 'exists:academic_years,id'],
            'month' => [$required, 'string', Rule::in($months)],
            'year' => [$required, 'integer', 'between:2000,2100'],
            'tuition_fee' => ['nullable', ...$amount],
            'admission_fee' => ['nullable', ...$amount],
            'other_fee' => ['nullable', ...$amount],
            'total_amount' => ['nullable', ...$amount],
            'paid_amount' => [$required, ...$amount],
            'payment_method' => ['nullable', 'string', 'max:50'],
            'payment_date' => ['nullable', 'date'],
            'receipt_no' => ['nullable', 'string', 'max:255', Rule::unique('fee_collections', 'receipt_no')->ignore($existing?->id)],
        ]);

        $total = $data['total_amount']
            ?? $existing?->total_amount
            ?? (float) ($data['tuition_fee'] ?? 0) + (float) ($data['admission_fee'] ?? 0) + (float) ($data['other_fee'] ?? 0);
        $paid = $data['paid_amount'] ?? $existing?->paid_amount ?? 0;
        if ((float) $paid > (float) $total && (float) $total > 0) {
            throw ValidationException::withMessages(['paid_amount' => 'The paid amount cannot be more than the total amount.']);
        }
        $data['total_amount'] = max((float) $total, (float) $paid);
        $data['due_amount'] = $data['total_amount'] - (float) $paid;
        $data['payment_method'] ??= $existing?->payment_method ?? 'cash';
        $data['payment_date'] ??= $existing?->payment_date ?? now()->toDateString();

        return $data;
    }

    private function validateStudentPayload(Request $request, ?Student $existing = null): void
    {
        $guardian = $request->input('guardian');
        if (is_string($guardian)) {
            $decoded = json_decode($guardian, true);
            if (! is_array($decoded)) {
                throw ValidationException::withMessages(['guardian' => 'The guardian details are not valid.']);
            }
            $request->merge(['guardian' => $decoded]);
        }

        $required = $existing ? 'sometimes' : 'required';
        $text = ['nullable', 'string', 'max:255'];
        $classId = $request->input('class_id');
        $request->validate([
            'student_id' => ['nullable', 'string', 'max:255', Rule::unique('students', 'student_id')->ignore($existing?->id)],
            'name' => [$required, 'string', 'max:255'],
            'name_bangla' => $text,
            'gender' => ['nullable', 'string', 'max:50'],
            'date_of_birth' => ['nullable', 'date'],
            'birth_certificate_no' => $text,
            'blood_group' => ['nullable', 'string', 'max:20'],
            'religion' => ['nullable', 'string', 'max:100'],
            'admission_date' => ['nullable', 'date'],
            'class_id' => [$required, 'integer', 'exists:school_classes,id'],
            'section_id' => ['nullable', 'integer', $classId
                ? Rule::exists('sections', 'id')->where(fn ($query) => $query->where('class_id', $classId))
                : 'exists:sections,id'],
            'academic_year_id' => ['nullable', 'integer', 'exists:academic_years,id'],
            'roll_no' => ['nullable', 'string', 'max:50'],
            'status' => ['nullable', 'string', Rule::in(['active', 'inactive'])],
            'permanent_village' => $text,
            'permanent_post_office' => $text,
            'permanent_thana' => $text,
            'permanent_district' => $text,
            'current_house' => $text,
            'current_road' => $text,
            'current_ward' => $text,
            'current_thana' => $text,
            'current_district' => $text,
            'previous_school' => $text,
            'previous_class' => $text,
            'guardian' => ['nullable', 'array'],
            'guardian.*' => $text,
            'guardian.father_phone' => ['nullable', 'string', 'max:50'],
            'guardian.mother_phone' => ['nullable', 'string', 'max:50'],
            'guardian.guardian_phone' => ['nullable', 'string', 'max:50'],
            'guardian.signature_date' => ['nullable', 'date'],
        ]);
    }

    private function validateTeacherPayload(Request $request, ?Teacher $existing = null): void
    {
        $text = ['nullable', 'string', 'max:255'];
        $request->validate([
            'name' => [$existing ? 'sometimes' : 'required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('teachers', 'email')->ignore($existing?->id)],
            'phone' => ['nullable', 'string', 'max:50'],
            'nid' => $text,
            'designation' => $text,
            'qualification' => $text,
            'salary' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'joining_date' => ['nullable', 'date'],
            'address' => ['nullable', 'string', 'max:5000'],
            'status' => ['nullable', 'string', Rule::in(['active', 'inactive'])],
            'login_password' => ['nullable', 'string', 'min:12', 'max:255'],
        ]);

        if (! $request->filled('login_password')) {
            return;
        }
        $email = $request->has('email') ? $request->input('email') : $existing?->email;
        if (! $email) {
            throw ValidationException::withMessages(['email' => 'An email address is required to create a login.']);
        }
        $taken = User::query()->where('email', $email)->when($existing?->user_id, fn ($query, $userId) => $query->where('id', '!=', $userId))->exists();
        if ($taken) {
            throw ValidationException::withMessages(['email' => 'A login with this email already exists.']);
        }
    }

    /**
     * Create (or reset) the Teacher-role login for a teacher and link it.
     */
    private function provisionTeacherLogin(Teacher $teacher, string $password): void
    {
        DB::transaction(function () use ($teacher, $password) {
            $user = $teacher->user_id ? User::find($teacher->user_id) : null;
            $attributes = ['name' => $teacher->name, 'email' => $teacher->email, 'password' => Hash::make($password)];
            if ($user) {
                $user->forceFill($attributes)->save();
                $user->tokens()->delete();
            } else {
                $user = User::create($attributes);
                $teacher->forceFill(['user_id' => $user->id])->save();
            }
            if (! $user->hasRole('Teacher')) {
                $user->assignRole('Teacher');
            }
        });
    }

    private function validateNoticePayload(Request $request, ?Notice $existing = null): void
    {
        $required = $existing ? 'sometimes' : 'required';
        $expiryAfter = $request->has('publish_date') || ! $existing?->publish_date
            ? 'after_or_equal:publish_date'
            : 'after_or_equal:'.Carbon::parse($existing->publish_date)->toDateString();
        $request->validate([
            'title' => [$required, 'string', 'max:255'],
            'body' => [$required, 'string', 'max:20000'],
            'publish_date' => ['nullable', 'date'],
            'expiry_date' => ['nullable', 'date', $expiryAfter],
            'is_published' => ['sometimes', 'boolean'],
            'target' => ['nullable', 'string', Rule::in(['all', 'students', 'teachers'])],
        ]);
    }

    private function validateAcademicYearPayload(Request $request, ?AcademicYear $existing = null): void
    {
        $startAfter = $request->has('start_date') || ! $existing?->start_date
            ? 'after_or_equal:start_date'
            : 'after_or_equal:'.Carbon::parse($existing->start_date)->toDateString();
        $request->validate([
            'name' => [$existing ? 'sometimes' : 'required', 'string', 'max:255', Rule::unique('academic_years', 'name')->ignore($existing?->id)],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', $startAfter],
            'is_current' => ['sometimes', 'boolean'],
        ]);
    }

    private function validateClassPayload(Request $request, ?SchoolClass $existing = null): void
    {
        $yearId = $request->has('academic_year_id') ? $request->input('academic_year_id') : $existing?->academic_year_id;
        if ($existing) {
            $request->mergeIfMissing(['name' => $existing->name]);
        }
        $request->validate([
            'name' => [
                $existing ? 'sometimes' : 'required',
                'string',
                'max:255',
                Rule::unique('school_classes', 'name')->where(fn ($query) => $query->where('academic_year_id', $yearId))->ignore($existing?->id),
            ],
            'sort_order' => ['nullable', 'integer', 'between:0,65535'],
            'academic_year_id' => ['nullable', 'integer', 'exists:academic_years,id'],
        ], ['name.unique' => 'A class with this name already exists in this academic year.']);
    }

    private function validateSectionPayload(Request $request, ?Section $existing = null): void
    {
        $classId = $request->input('class_id', $existing?->class_id);
        if ($existing) {
            $request->mergeIfMissing(['name' => $existing->name]);
        }
        $request->validate([
            'class_id' => [$existing ? 'sometimes' : 'required', 'integer', 'exists:school_classes,id'],
            'name' => [
                $existing ? 'sometimes' : 'required',
                'string',
                'max:255',
                Rule::unique('sections', 'name')->where(fn ($query) => $query->where('class_id', $classId))->ignore($existing?->id),
            ],
        ], ['name.unique' => 'This class already has a section with that name.']);
    }
}
