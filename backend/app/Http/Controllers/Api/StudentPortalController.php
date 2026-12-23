<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\ClassRoutine;
use App\Models\Exam;
use App\Models\FeeCollection;
use App\Models\Mark;
use App\Models\Notice;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StudentPortalController extends Controller
{
    public function createUser(Request $request, $studentId)
    {
        $st = Student::findOrFail($studentId);
        $existing = $st->user_id ? User::find($st->user_id) : null;
        $v = $request->validate([
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($existing?->id)],
            'password' => 'required|string|min:12|max:255',
        ]);

        $u = DB::transaction(function () use ($st, $existing, $v) {
            if ($existing) {
                $existing->forceFill(['name' => $st->name.' (Guardian)', 'email' => $v['email'], 'password' => Hash::make($v['password'])])->save();
                $existing->tokens()->delete();
                $u = $existing;
            } else {
                $u = User::create(['name' => $st->name.' (Guardian)', 'email' => $v['email'], 'password' => Hash::make($v['password'])]);
                $st->user_id = $u->id;
                $st->save();
            }
            if (! $u->hasRole('Guardian')) {
                $u->assignRole('Guardian');
            }

            return $u;
        });

        return response()->json(['user' => $u, 'student' => $st]);
    }

    /**
     * Link an existing guardian login to another student (for example a sibling).
     */
    public function linkUser(Request $request, $studentId)
    {
        $v = $request->validate(['email' => 'required|email|max:255']);
        $student = Student::findOrFail($studentId);
        $user = User::where('email', $v['email'])->first();
        if (! $user || ! $user->hasRole('Guardian') || $user->getRoleNames()->count() > 1) {
            throw ValidationException::withMessages(['email' => 'No guardian login exists with this email.']);
        }
        if ($student->user_id && (int) $student->user_id !== $user->id) {
            throw ValidationException::withMessages(['email' => 'This student already has a different portal login.']);
        }
        $student->user_id = $user->id;
        $student->save();

        return response()->json(['user' => $user, 'student' => $student]);
    }

    /**
     * The students a login can open: every linked record except those that were
     * promoted into a newer record that is also linked. Newest class year first for
     * each child; children ordered by name.
     */
    private function children(User $user)
    {
        $linked = Student::query()->where('user_id', $user->id)->with('schoolClass:id,name')->get();
        $superseded = $linked->pluck('promoted_from_id')->filter()->all();

        return $linked->reject(fn (Student $student) => in_array($student->id, $superseded, true) || $student->status === 'inactive')
            ->sortBy([['name', 'asc'], ['id', 'asc']])
            ->values();
    }

    public function me(Request $request)
    {
        $children = $this->children($request->user());
        if ($children->isEmpty()) {
            return response()->json(['error' => 'No student linked. Please contact school office.'], 404);
        }
        $requested = $request->query('student_id');
        $st = $requested === null ? $children->first() : $children->firstWhere('id', (int) $requested);
        if (! $st) {
            return response()->json(['error' => 'This student is not linked to your login.'], 404);
        }
        $st->load(['schoolClass', 'section', 'guardian']);
        $total = Attendance::where('student_id', $st->id)->count();
        $present = Attendance::where('student_id', $st->id)->where('status', 'present')->count();
        $attendPct = $total > 0 ? round($present / $total * 100, 1) : 0;
        $fees = FeeCollection::where('student_id', $st->id)->latest()->take(10)->get();
        $exams = Exam::latest()->take(5)->get();
        $results = [];
        foreach ($exams as $ex) {
            $marks = Mark::where('exam_id', $ex->id)->where('student_id', $st->id)->get();
            if ($marks->count() > 0) {
                $results[] = ['exam' => $ex, 'total' => $marks->sum('obtained_mark'), 'full' => $marks->sum('full_mark')];
            }
        }
        $routines = ClassRoutine::with(['subject', 'teacher:id,name'])->where('class_id', $st->class_id)->get();
        $notices = Notice::currentlyVisible(['all', 'students'])->latest()->take(10)->get(['id', 'title', 'body', 'publish_date', 'expiry_date']);

        return response()->json(['student' => $st, 'attendance' => ['total' => $total, 'present' => $present, 'percent' => $attendPct], 'fees' => $fees, 'results' => $results, 'routines' => $routines, 'notices' => $notices, 'children' => $children->map(fn (Student $child) => ['id' => $child->id, 'name' => $child->name, 'class_name' => $child->schoolClass?->name])->values()]);
    }
}
