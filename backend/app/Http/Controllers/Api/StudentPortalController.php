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

    public function me(Request $request)
    {
        $st = Student::where('user_id', $request->user()->id)->with(['schoolClass', 'section', 'guardian'])->orderByDesc('academic_year_id')->orderByDesc('id')->first();
        if (! $st) {
            return response()->json(['error' => 'No student linked. Please contact school office.'], 404);
        }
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

        return response()->json(['student' => $st, 'attendance' => ['total' => $total, 'present' => $present, 'percent' => $attendPct], 'fees' => $fees, 'results' => $results, 'routines' => $routines, 'notices' => $notices]);
    }
}
