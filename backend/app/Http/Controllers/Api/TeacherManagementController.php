<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Teacher;
use App\Support\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;

class TeacherManagementController extends Controller
{
    private const FIELDS = ['name', 'email', 'phone', 'nid', 'designation', 'qualification', 'salary', 'joining_date', 'address', 'status'];

    private function query(Request $request)
    {
        $softDeleteReady = Schema::hasColumn('teachers', 'deleted_at');
        $trash = $request->boolean('trash');
        if ($trash && ! $softDeleteReady) {
            return null;
        }

        $query = Teacher::query();
        if ($softDeleteReady) {
            $trash ? $query->whereNotNull('deleted_at') : $query->whereNull('deleted_at');
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->query('search'));
            $query->where(function ($where) use ($search) {
                foreach (['name', 'email', 'phone', 'nid', 'designation', 'qualification'] as $field) {
                    $where->orWhere($field, 'like', '%'.$search.'%');
                }
            });
        }
        foreach (['designation', 'status'] as $field) {
            if ($request->filled($field)) $query->where($field, $request->query($field));
        }

        $direction = $request->query('sort_direction') === 'asc' ? 'asc' : 'desc';
        $sortable = ['id', 'name', 'email', 'phone', 'designation', 'qualification', 'salary', 'joining_date', 'status'];
        $sortBy = $request->query('sort_by', 'id');
        $query->orderBy(in_array($sortBy, $sortable, true) ? $sortBy : 'id', $direction);

        return [$query, $softDeleteReady];
    }

    public function index(Request $request)
    {
        $result = $this->query($request);
        if ($result === null) return response()->json(['message' => 'Teacher trash is unavailable until its soft-delete migration is applied.'], 409);
        [$query, $softDeleteReady] = $result;
        $perPage = max(1, min((int) $request->query('per_page', 25), 100));
        $page = $query->paginate($perPage);
        $payload = $page->toArray();
        $payload['soft_delete_ready'] = $softDeleteReady;
        if ($request->boolean('with_filter_options')) {
            $optionsQuery = Teacher::query();
            if ($softDeleteReady) $optionsQuery->whereNull('deleted_at');
            $payload['filter_options'] = [
                'designations' => $optionsQuery->whereNotNull('designation')->distinct()->orderBy('designation')->pluck('designation'),
            ];
        }

        return response()->json($payload);
    }

    public function export(Request $request)
    {
        $result = $this->query($request);
        if ($result === null) return response()->json(['message' => 'Teacher trash is unavailable until its soft-delete migration is applied.'], 409);
        [$query] = $result;
        $fields = self::FIELDS;

        return response()->streamDownload(function () use ($query, $fields) {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, $fields);
            $query->chunk(500, function ($teachers) use ($output, $fields) {
                foreach ($teachers as $teacher) {
                    fputcsv($output, array_map(fn ($field) => $teacher->{$field}, $fields));
                }
            });
            fclose($output);
        }, $request->boolean('trash') ? 'teachers-trash.csv' : 'teachers.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function import(Request $request)
    {
        $request->validate(['file' => 'required|file|mimes:csv,txt|max:10240']);
        $stream = fopen($request->file('file')->getRealPath(), 'r');
        $headers = fgetcsv($stream);
        if (! is_array($headers) || ! $headers) {
            fclose($stream);
            return response()->json(['message' => 'The CSV file is empty or missing headers.'], 422);
        }
        $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $headers[0]);
        $headers = array_map(fn ($header) => strtolower(trim((string) $header)), $headers);
        $unknown = array_values(array_diff($headers, self::FIELDS));
        if ($unknown || ! in_array('name', $headers, true)) {
            fclose($stream);
            return response()->json(['message' => $unknown ? 'Unsupported CSV columns: '.implode(', ', $unknown) : 'CSV must contain a name column.'], 422);
        }

        $rows = [];
        $errors = [];
        $seenEmails = [];
        $line = 1;
        while (($values = fgetcsv($stream)) !== false) {
            $line++;
            if ($values === [null] || (count($values) === 1 && trim((string) $values[0]) === '')) continue;
            if (count($values) !== count($headers)) {
                $errors[] = ['row' => $line, 'message' => 'Column count does not match the header.'];
                continue;
            }
            $raw = array_combine($headers, $values);
            $teacher = [];
            foreach (self::FIELDS as $field) {
                if (array_key_exists($field, $raw)) $teacher[$field] = trim((string) $raw[$field]) === '' ? null : trim((string) $raw[$field]);
            }
            if (isset($teacher['email']) && isset($seenEmails[strtolower($teacher['email'])])) {
                $errors[] = ['row' => $line, 'message' => 'Duplicate email in this CSV file.'];
                continue;
            }
            if (! empty($teacher['email'])) $seenEmails[strtolower($teacher['email'])] = true;
            $validator = Validator::make($teacher, [
                'name' => 'required|string|max:255',
                'email' => 'nullable|email|max:255|unique:teachers,email',
                'phone' => 'nullable|string|max:255',
                'nid' => 'nullable|string|max:255',
                'designation' => 'nullable|string|max:255',
                'qualification' => 'nullable|string|max:255',
                'salary' => 'nullable|numeric|min:0',
                'joining_date' => 'nullable|date',
                'address' => 'nullable|string|max:5000',
                'status' => 'nullable|in:active,inactive',
            ]);
            if ($validator->fails()) {
                $errors[] = ['row' => $line, 'message' => implode(' ', $validator->errors()->all())];
                continue;
            }
            $teacher['status'] = ($teacher['status'] ?? null) ?: 'active';
            $rows[] = $teacher;
            if (count($rows) + count($errors) > 1000) {
                $errors[] = ['row' => $line, 'message' => 'A maximum of 1,000 teachers can be imported at once.'];
                break;
            }
        }
        fclose($stream);

        if (! $rows && ! $errors) return response()->json(['message' => 'CSV contains no teacher rows.'], 422);
        if ($errors) return response()->json(['message' => 'Import stopped. Fix the listed rows and upload the CSV again.', 'errors' => $errors], 422);

        DB::transaction(function () use ($rows) {
            foreach ($rows as $teacher) Teacher::create($teacher);
        });

        return response()->json(['ok' => true, 'imported' => count($rows)]);
    }

    public function destroy(int $id)
    {
        if (! Schema::hasColumn('teachers', 'deleted_at')) {
            return response()->json(['message' => 'Teacher soft delete is unavailable until its soft-delete migration is applied.'], 409);
        }
        $teacher = Teacher::query()->whereNull('deleted_at')->findOrFail($id);
        $old = $teacher->getAttributes();
        $deletedAt = now();
        DB::table('teachers')->where('id', $teacher->id)->update(['deleted_at' => $deletedAt]);
        ActivityLogger::recordSnapshot('deleted', 'Teacher', $teacher->id, $teacher->name, ['old' => $old, 'new' => ['deleted_at' => $deletedAt->toISOString()]]);
        return response()->json(['ok' => true]);
    }

    public function destroyMany(Request $request)
    {
        if (! Schema::hasColumn('teachers', 'deleted_at')) return response()->json(['message' => 'Teacher soft delete is unavailable until its soft-delete migration is applied.'], 409);
        $validated = $request->validate(['ids' => 'required|array|min:1', 'ids.*' => 'integer|distinct']);
        $teachers = Teacher::query()->whereIn('id', $validated['ids'])->whereNull('deleted_at')->get();
        $deletedAt = now();
        $count = DB::table('teachers')->whereIn('id', $validated['ids'])->whereNull('deleted_at')->update(['deleted_at' => $deletedAt]);
        foreach ($teachers as $teacher) {
            ActivityLogger::recordSnapshot('deleted', 'Teacher', $teacher->id, $teacher->name, ['old' => $teacher->getAttributes(), 'new' => ['deleted_at' => $deletedAt->toISOString()]]);
        }
        return response()->json(['ok' => true, 'deleted' => $count]);
    }

    public function restore(Request $request, ?int $id = null)
    {
        if (! Schema::hasColumn('teachers', 'deleted_at')) return response()->json(['message' => 'Teacher restore is unavailable until its soft-delete migration is applied.'], 409);
        $ids = $id !== null ? [$id] : $request->validate(['ids' => 'required|array|min:1', 'ids.*' => 'integer|distinct'])['ids'];
        $teachers = Teacher::query()->whereIn('id', $ids)->whereNotNull('deleted_at')->get();
        $query = DB::table('teachers')->whereIn('id', $ids)->whereNotNull('deleted_at');
        $restored = $query->update(['deleted_at' => null]);
        foreach ($teachers as $teacher) {
            $old = $teacher->getAttributes();
            $old['deleted_at'] = $teacher->deleted_at ? Carbon::parse($teacher->deleted_at)->toISOString() : null;
            ActivityLogger::recordSnapshot('restored', 'Teacher', $teacher->id, $teacher->name, ['old' => $old, 'new' => ['deleted_at' => null]]);
        }
        return response()->json(['ok' => true, 'restored' => $restored]);
    }
}
