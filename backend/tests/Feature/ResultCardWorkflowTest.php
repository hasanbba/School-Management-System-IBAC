<?php

namespace Tests\Feature;

use App\Models\Exam;
use App\Models\Mark;
use App\Models\SchoolClass;
use App\Models\SchoolSetting;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ResultCardWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_result_endpoints_require_authentication_and_manage_exams_permission(): void
    {
        $this->getJson('/api/results?exam_id=1')->assertUnauthorized();
        $this->getJson('/api/results/student/1/exam/1')->assertUnauthorized();

        Sanctum::actingAs(User::factory()->create(), ['*']);
        $this->getJson('/api/results?exam_id=1')->assertForbidden();
        $this->getJson('/api/results/student/1/exam/1')->assertForbidden();
    }

    public function test_class_results_require_a_valid_exam(): void
    {
        $this->authenticateWithExamPermission();

        $this->getJson('/api/results')->assertStatus(400)->assertJsonPath('error', 'exam_id required');
        $this->getJson('/api/results?exam_id=9999')->assertNotFound();
        $this->getJson('/api/results/student/9999/exam/9999')->assertNotFound();
    }

    public function test_class_results_are_ranked_by_gpa_then_total_with_pass_and_fail_status(): void
    {
        $this->authenticateWithExamPermission();
        [$exam, $class, $bangla, $math] = $this->examClassAndSubjects();
        $this->studentWithMarks('Top Student', $class, $exam, [[$bangla, 90], [$math, 80]]);
        $this->studentWithMarks('Middle Student', $class, $exam, [[$bangla, 75], [$math, 65]]);
        $this->studentWithMarks('Failing Student', $class, $exam, [[$bangla, 85], [$math, 30]]);
        $this->studentWithMarks('Tied Student', $class, $exam, [[$bangla, 80], [$math, 80]]);

        $response = $this->getJson("/api/results?exam_id=$exam->id&class_id=$class->id")->assertOk()->assertJsonPath('exam.name', 'First term');

        $results = collect($response->json('results'));
        $this->assertSame(['Top Student', 'Tied Student', 'Middle Student', 'Failing Student'], $results->pluck('student.name')->all());
        $this->assertSame([1, 2, 3, 4], $results->pluck('rank')->all());
        $this->assertEqualsCanonicalizing(['Bangla', 'Math'], $response->json('subjects'));

        $first = $results[0];
        $this->assertEquals(170, $first['total']);
        $this->assertEquals(200, $first['full']);
        $this->assertEquals(85, $first['percent']);
        $this->assertEquals(5, $first['gpa']);
        $this->assertSame('A+', $first['grade']);
        $this->assertSame('Pass', $first['status']);
        $this->assertEquals(['mark' => 90, 'full' => 100, 'percent' => 90, 'grade' => 'A+'], $first['subjects']['Bangla']);

        $this->assertEquals(3.5, $results[2]['gpa']);
        $this->assertSame('A', $results[2]['grade']);

        $this->assertSame('Fail', $results[3]['status']);
        $this->assertEquals(0, $results[3]['gpa']);
        $this->assertSame('F', $results[3]['subjects']['Math']['grade']);
    }

    public function test_class_and_section_filters_limit_the_students_and_trashed_students_are_hidden(): void
    {
        $this->authenticateWithExamPermission();
        [$exam, $class, $bangla] = $this->examClassAndSubjects();
        $otherClass = SchoolClass::query()->create(['name' => 'Class 2']);
        $sectionA = Section::query()->create(['class_id' => $class->id, 'name' => 'A']);
        $sectionB = Section::query()->create(['class_id' => $class->id, 'name' => 'B']);
        $this->studentWithMarks('In A', $class, $exam, [[$bangla, 70]], $sectionA);
        $this->studentWithMarks('In B', $class, $exam, [[$bangla, 70]], $sectionB);
        $this->studentWithMarks('Other Class', $otherClass, $exam, [[$bangla, 70]]);
        $this->studentWithMarks('Gone', $class, $exam, [[$bangla, 70]], $sectionA)->delete();

        $this->getJson("/api/results?exam_id=$exam->id")->assertOk()->assertJsonCount(3, 'results');
        $this->getJson("/api/results?exam_id=$exam->id&class_id=$class->id")->assertOk()->assertJsonCount(2, 'results');
        $this->getJson("/api/results?exam_id=$exam->id&class_id=$class->id&section_id=$sectionA->id")
            ->assertOk()->assertJsonCount(1, 'results')->assertJsonPath('results.0.student.name', 'In A');
    }

    public function test_only_marks_of_the_requested_exam_are_counted(): void
    {
        $this->authenticateWithExamPermission();
        [$exam, $class, $bangla] = $this->examClassAndSubjects();
        $otherExam = Exam::query()->create(['name' => 'Final']);
        $student = $this->studentWithMarks('Two Exams', $class, $exam, [[$bangla, 60]]);
        Mark::query()->create(['exam_id' => $otherExam->id, 'student_id' => $student->id, 'subject_id' => $bangla->id, 'subject_name' => 'Bangla', 'full_mark' => 100, 'obtained_mark' => 100]);

        $this->getJson("/api/results?exam_id=$exam->id")->assertOk()->assertJsonPath('results.0.total', 60);
        $this->getJson("/api/results/student/$student->id/exam/$otherExam->id")->assertOk()->assertJsonPath('total', 100);
    }

    public function test_student_without_marks_appears_last_with_zero_totals(): void
    {
        $this->authenticateWithExamPermission();
        [$exam, $class, $bangla] = $this->examClassAndSubjects();
        $this->studentWithMarks('Has Marks', $class, $exam, [[$bangla, 50]]);
        Student::query()->create(['name' => 'No Marks', 'class_id' => $class->id]);

        $results = collect($this->getJson("/api/results?exam_id=$exam->id")->assertOk()->json('results'));

        $this->assertSame('No Marks', $results->last()['student']['name']);
        $this->assertEquals(0, $results->last()['total']);
        $this->assertEquals(0, $results->last()['gpa']);
        $this->assertSame([], $results->last()['subjects']);
        $this->assertSame('No marks', $results->last()['status']);
        $this->assertSame('-', $results->last()['grade']);
        $this->assertSame('Pass', $results->first()['status']);
    }

    public function test_student_result_card_without_marks_is_not_reported_as_a_pass(): void
    {
        $this->authenticateWithExamPermission();
        [$exam, $class] = $this->examClassAndSubjects();
        $student = Student::query()->create(['name' => 'Absent From Exam', 'class_id' => $class->id]);

        $this->getJson("/api/results/student/$student->id/exam/$exam->id")
            ->assertOk()
            ->assertJsonCount(0, 'marks')
            ->assertJsonPath('total', 0)
            ->assertJsonPath('gpa', 0)
            ->assertJsonPath('grade', '-')
            ->assertJsonPath('status', 'No marks');
    }

    public function test_student_result_card_shows_each_subject_with_grade_and_point(): void
    {
        $this->authenticateWithExamPermission();
        [$exam, $class, $bangla, $math] = $this->examClassAndSubjects();
        $section = Section::query()->create(['class_id' => $class->id, 'name' => 'A']);
        $student = $this->studentWithMarks('Card Student', $class, $exam, [[$bangla, 72], [$math, 58]], $section);

        $this->getJson("/api/results/student/$student->id/exam/$exam->id")
            ->assertOk()
            ->assertJsonPath('student.name', 'Card Student')
            ->assertJsonPath('student.school_class.name', 'Class 1')
            ->assertJsonPath('student.section.name', 'A')
            ->assertJsonPath('exam.name', 'First term')
            ->assertJsonPath('marks.0.name', 'Bangla')
            ->assertJsonPath('marks.0.grade', 'A')
            ->assertJsonPath('marks.0.point', 4)
            ->assertJsonPath('marks.1.grade', 'C')
            ->assertJsonPath('total', 130)
            ->assertJsonPath('full', 200)
            ->assertJsonPath('percent', 65)
            ->assertJsonPath('gpa', 3)
            ->assertJsonPath('grade', 'B')
            ->assertJsonPath('status', 'Pass');
    }

    public function test_grade_boundaries_follow_the_default_scale(): void
    {
        $this->authenticateWithExamPermission();
        [$exam, $class, $bangla] = $this->examClassAndSubjects();
        $expected = [80 => 'A+', 79 => 'A', 70 => 'A', 60 => 'B', 50 => 'C', 40 => 'D', 39 => 'F'];

        foreach ($expected as $mark => $grade) {
            $student = $this->studentWithMarks("Mark $mark", $class, $exam, [[$bangla, $mark]]);

            $this->getJson("/api/results/student/$student->id/exam/$exam->id")
                ->assertOk()->assertJsonPath('grade', $grade)->assertJsonPath('status', $mark >= 40 ? 'Pass' : 'Fail');
        }
    }

    public function test_results_use_the_custom_grading_scale_saved_in_school_settings(): void
    {
        $this->authenticateWithExamPermission();
        SchoolSetting::query()->create(['grading_scale' => [
            ['min_percent' => 90, 'grade' => 'Excellent', 'point' => 4],
            ['min_percent' => 50, 'grade' => 'Good', 'point' => 2],
            ['min_percent' => 0, 'grade' => 'Fail', 'point' => 0],
        ]]);
        [$exam, $class, $bangla] = $this->examClassAndSubjects();
        $good = $this->studentWithMarks('Good Student', $class, $exam, [[$bangla, 85]]);
        $failed = $this->studentWithMarks('Weak Student', $class, $exam, [[$bangla, 45]]);

        $this->getJson("/api/results/student/$good->id/exam/$exam->id")
            ->assertOk()->assertJsonPath('grade', 'Good')->assertJsonPath('gpa', 2)->assertJsonPath('status', 'Pass');
        $this->getJson("/api/results/student/$failed->id/exam/$exam->id")
            ->assertOk()->assertJsonPath('grade', 'Fail')->assertJsonPath('gpa', 0)->assertJsonPath('status', 'Fail');
    }

    /**
     * @return array{0: Exam, 1: SchoolClass, 2: Subject, 3: Subject}
     */
    private function examClassAndSubjects(): array
    {
        $exam = Exam::query()->create(['name' => 'First term']);
        $class = SchoolClass::query()->create(['name' => 'Class 1']);
        $bangla = Subject::query()->create(['name' => 'Bangla']);
        $math = Subject::query()->create(['name' => 'Math']);
        $bangla->classes()->attach($class->id);
        $math->classes()->attach($class->id);

        return [$exam, $class, $bangla, $math];
    }

    /**
     * @param  list<array{0: Subject, 1: int}>  $marks
     */
    private function studentWithMarks(string $name, SchoolClass $class, Exam $exam, array $marks, ?Section $section = null): Student
    {
        $student = Student::query()->create(['name' => $name, 'class_id' => $class->id, 'section_id' => $section?->id]);
        foreach ($marks as [$subject, $obtained]) {
            Mark::query()->create([
                'exam_id' => $exam->id,
                'student_id' => $student->id,
                'subject_id' => $subject->id,
                'subject_name' => $subject->name,
                'full_mark' => 100,
                'obtained_mark' => $obtained,
            ]);
        }

        return $student;
    }

    private function authenticateWithExamPermission(): User
    {
        $permission = Permission::query()->create(['name' => 'manage-exams', 'guard_name' => 'web']);
        $role = Role::query()->create(['name' => 'exam-manager', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        $user = User::factory()->create();
        $user->assignRole($role);

        Sanctum::actingAs($user, ['*']);

        return $user;
    }
}
