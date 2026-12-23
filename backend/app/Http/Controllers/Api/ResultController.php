<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\Mark;
use App\Models\SchoolSetting;
use App\Models\Student;
use Illuminate\Http\Request;

class ResultController extends Controller
{
    private ?array $gradingScale = null;

    public const NO_MARKS_STATUS = 'No marks';

    public const NO_MARKS_GRADE = '-';

    private function resultStatus(int $subjectCount, bool $failed): string
    {
        if ($subjectCount === 0) {
            return self::NO_MARKS_STATUS;
        }

        return $failed ? 'Fail' : 'Pass';
    }

    public function getGrade($percent)
    {
        $this->gradingScale ??= SchoolSetting::first()?->grading_scale ?: GradingScaleController::DEFAULT_SCALE;
        foreach ($this->gradingScale as $row) {
            if ($percent >= $row['min_percent']) {
                return ['grade' => $row['grade'], 'point' => (float) $row['point']];
            }
        }

        return ['grade' => 'F', 'point' => 0];
    }

    public function index(Request $request)
    {
        $exam_id = $request->exam_id;
        $class_id = $request->class_id;
        $section_id = $request->section_id;
        if (! $exam_id) {
            return response()->json(['error' => 'exam_id required'], 400);
        }
        $exam = Exam::findOrFail($exam_id);
        $students = Student::query();
        if ($class_id) {
            $students->where('class_id', $class_id);
        }
        if ($section_id) {
            $students->where('section_id', $section_id);
        }
        $students = $students->with('schoolClass')->get();
        $result = [];
        $allSubjects = [];
        foreach ($students as $st) {
            $marks = Mark::with('subject')->where('exam_id', $exam_id)->where('student_id', $st->id)->get();
            $total = 0;
            $full = 0;
            $points = 0;
            $subjCount = 0;
            $failed = false;
            $subjects = [];
            foreach ($marks as $m) {
                $total += $m->obtained_mark;
                $full += $m->full_mark;
                $perc = $m->full_mark > 0 ? ($m->obtained_mark / $m->full_mark * 100) : 0;
                $g = $this->getGrade($perc);
                $points += $g['point'];
                $subjCount++;
                if ($g['point'] == 0) {
                    $failed = true;
                }
                $name = $m->subject_name ?? $m->subject->name ?? $m->subject_id;
                $subjects[$name] = ['mark' => $m->obtained_mark, 'full' => $m->full_mark, 'percent' => round($perc, 1), 'grade' => $g['grade']];
                $allSubjects[$name] = true;
            }
            $gpa = $subjCount > 0 ? $points / $subjCount : 0;
            $overall = $full > 0 ? $total / $full * 100 : 0;
            $overallGrade = $this->getGrade($overall);
            $result[] = ['student' => $st, 'subjects' => $subjects, 'total' => $total, 'full' => $full, 'percent' => round($overall, 2), 'gpa' => round($failed ? 0 : $gpa, 2), 'grade' => $subjCount > 0 ? $overallGrade['grade'] : self::NO_MARKS_GRADE, 'status' => $this->resultStatus($subjCount, $failed)];
        }
        // rank by gpa then total
        usort($result, fn ($a, $b) => $b['gpa'] <=> $a['gpa'] ?: $b['total'] <=> $a['total']);
        foreach ($result as $i => $r) {
            $result[$i]['rank'] = $i + 1;
        }

        return response()->json(['exam' => $exam, 'subjects' => array_keys($allSubjects), 'results' => $result]);
    }

    public function studentResult(Request $request, $studentId, $examId)
    {
        $st = Student::with(['schoolClass', 'section'])->findOrFail($studentId);
        $exam = Exam::findOrFail($examId);
        $marks = Mark::with('subject')->where('exam_id', $examId)->where('student_id', $studentId)->get();
        $total = 0;
        $full = 0;
        $points = 0;
        $subjCount = 0;
        $failed = false;
        $subs = [];
        foreach ($marks as $m) {
            $total += $m->obtained_mark;
            $full += $m->full_mark;
            $perc = $m->full_mark > 0 ? ($m->obtained_mark / $m->full_mark * 100) : 0;
            $g = $this->getGrade($perc);
            $points += $g['point'];
            $subjCount++;
            if ($g['point'] == 0) {
                $failed = true;
            }
            $subs[] = ['name' => $m->subject_name ?? $m->subject->name, 'mark' => $m->obtained_mark, 'full' => $m->full_mark, 'percent' => round($perc, 1), 'grade' => $g['grade'], 'point' => $g['point']];
        }
        $gpa = $subjCount > 0 ? $points / $subjCount : 0;
        $overall = $full > 0 ? $total / $full * 100 : 0;

        return response()->json(['student' => $st, 'exam' => $exam, 'marks' => $subs, 'total' => $total, 'full' => $full, 'percent' => round($overall, 2), 'gpa' => round($failed ? 0 : $gpa, 2), 'grade' => $subjCount > 0 ? $this->getGrade($overall)['grade'] : self::NO_MARKS_GRADE, 'status' => $this->resultStatus($subjCount,$failed)]);
    }
}
