<?php

namespace Tests\Feature;

use App\Models\Exam;
use App\Models\Mark;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ExamMarksWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_exams_and_marks_can_be_created_loaded_updated_and_deleted(): void
    {
        $this->authenticateWithExamPermission();

        $this->postJson('/api/exams', [
            'name' => 'Invalid date range',
            'start_date' => '2026-11-12',
            'end_date' => '2026-11-10',
        ])->assertUnprocessable()->assertJsonValidationErrors('end_date');

        $exam = $this->postJson('/api/exams', [
            'name' => 'Midterm workflow test',
            'start_date' => '2026-11-10',
            'end_date' => '2026-11-12',
        ])->assertCreated()->assertJsonPath('name', 'Midterm workflow test');
        $examId = (int) $exam->json('id');

        $this->putJson("/api/exams/$examId", [
            'name' => 'Updated midterm workflow test',
            'start_date' => '2026-11-11',
            'end_date' => '2026-11-13',
        ])->assertOk()->assertJsonPath('name', 'Updated midterm workflow test');

        $class = SchoolClass::query()->create(['name' => 'Workflow Class']);
        $subject = Subject::query()->create(['name' => 'Workflow Mathematics']);
        $subject->classes()->attach($class->id);
        $student = Student::query()->create(['name' => 'Workflow Student', 'class_id' => $class->id]);
        $mark = $this->postJson('/api/marks', [
            'exam_id' => $examId,
            'student_id' => $student->id,
            'subject_id' => $subject->id,
            'subject_name' => $subject->name,
            'full_mark' => 100,
            'obtained_mark' => 82,
        ])->assertCreated();
        $markId = (int) $mark->json('id');

        $this->postJson('/api/marks', [
            'exam_id' => $examId,
            'student_id' => $student->id,
            'subject_id' => $subject->id,
            'full_mark' => 100,
            'obtained_mark' => 101,
        ])->assertUnprocessable()->assertJsonValidationErrors('obtained_mark');
        $this->postJson('/api/marks', [
            'exam_id' => $examId,
            'student_id' => $student->id,
            'subject_id' => $subject->id,
            'full_mark' => 100,
            'obtained_mark' => 70,
        ])->assertUnprocessable()->assertJsonValidationErrors('subject_id');

        $this->getJson("/api/exams/$examId")
            ->assertOk()
            ->assertJsonPath('name', 'Updated midterm workflow test');
        $marksResponse = $this->getJson("/api/marks?exam_id=$examId")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.student.name', 'Workflow Student')
            ->assertJsonPath('data.0.subject.name', 'Workflow Mathematics');
        $this->assertSame(82.0, (float) $marksResponse->json('data.0.obtained_mark'));

        $updatedMark = $this->putJson("/api/marks/$markId", [
            'exam_id' => $examId,
            'student_id' => $student->id,
            'subject_id' => $subject->id,
            'subject_name' => $subject->name,
            'full_mark' => 100,
            'obtained_mark' => 91,
        ])->assertOk();
        $this->assertSame(91.0, (float) $updatedMark->json('obtained_mark'));
        $marksResponse = $this->getJson("/api/marks?exam_id=$examId")
            ->assertOk()
            ->assertJsonCount(1, 'data');
        $this->assertSame(91.0, (float) $marksResponse->json('data.0.obtained_mark'));

        $this->deleteJson("/api/marks/$markId")->assertOk();
        $this->getJson("/api/marks?exam_id=$examId")->assertOk()->assertJsonCount(0, 'data');
        $remainingSubject = Subject::query()->create(['name' => 'Workflow Science']);
        $remainingSubject->classes()->attach($class->id);
        $remainingMark = $this->postJson('/api/marks', [
            'exam_id' => $examId,
            'student_id' => $student->id,
            'subject_id' => $remainingSubject->id,
            'full_mark' => 50,
            'obtained_mark' => 44,
        ])->assertCreated();
        $this->deleteJson("/api/exams/$examId")->assertOk();
        $this->getJson('/api/exams')->assertOk()->assertJsonCount(0, 'data');
        $this->assertDatabaseMissing('marks', ['id' => $remainingMark->json('id')]);
    }

    public function test_student_result_uses_saved_marks_to_calculate_grade_and_totals(): void
    {
        $this->authenticateWithExamPermission();
        $exam = Exam::query()->create(['name' => 'Result workflow test']);
        $student = Student::query()->create(['name' => 'Result Student']);
        $subject = Subject::query()->create(['name' => 'Workflow English']);
        Mark::query()->create([
            'exam_id' => $exam->id,
            'student_id' => $student->id,
            'subject_id' => $subject->id,
            'subject_name' => $subject->name,
            'full_mark' => 100,
            'obtained_mark' => 85,
        ]);

        $this->getJson("/api/results/student/$student->id/exam/$exam->id")
            ->assertOk()
            ->assertJsonPath('student.name', 'Result Student')
            ->assertJsonPath('exam.name', 'Result workflow test')
            ->assertJsonPath('total', 85)
            ->assertJsonPath('full', 100)
            ->assertJsonPath('percent', 85)
            ->assertJsonPath('grade', 'A+')
            ->assertJsonPath('status', 'Pass');
    }

    public function test_marks_can_be_filtered_by_class_and_show_class_context(): void
    {
        $this->authenticateWithExamPermission();
        $exam = Exam::query()->create(['name' => 'Class filter test']);
        $subject = Subject::query()->create(['name' => 'Class filter subject']);
        $firstClass = SchoolClass::query()->create(['name' => 'Class One']);
        $secondClass = SchoolClass::query()->create(['name' => 'Class Two']);
        $firstStudent = Student::query()->create(['name' => 'Same Name Student', 'student_id' => 'ST-ONE', 'class_id' => $firstClass->id]);
        $secondStudent = Student::query()->create(['name' => 'Same Name Student', 'student_id' => 'ST-TWO', 'class_id' => $secondClass->id]);
        foreach ([$firstStudent, $secondStudent] as $student) {
            Mark::query()->create([
                'exam_id' => $exam->id,
                'student_id' => $student->id,
                'subject_id' => $subject->id,
                'subject_name' => $subject->name,
                'full_mark' => 100,
                'obtained_mark' => 80,
            ]);
        }

        $this->getJson("/api/marks?exam_id=$exam->id&class_id=$firstClass->id")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.student.student_id', 'ST-ONE')
            ->assertJsonPath('data.0.student.school_class.name', 'Class One');
    }

    public function test_csv_import_and_filtered_export_keep_student_class_identity(): void
    {
        $this->authenticateWithExamPermission();
        $exam = Exam::query()->create(['name' => 'CSV marks test']);
        $class = SchoolClass::query()->create(['name' => 'CSV Class']);
        $student = Student::query()->create(['name' => 'CSV Student', 'student_id' => 'CSV-001', 'class_id' => $class->id]);
        $subject = Subject::query()->create(['name' => 'CSV Subject']);
        $subject->classes()->attach($class->id);
        $csv = implode(',', ['exam_id', 'exam_name', 'student_id', 'student_name', 'class_id', 'class_name', 'subject_id', 'subject_name', 'full_mark', 'obtained_mark', 'remarks'])."\r\n";
        $csv .= implode(',', [$exam->id, $exam->name, $student->student_id, $student->name, $class->id, $class->name, $subject->id, $subject->name, '100', '87', 'Good progress'])."\r\n";

        $this->postJson('/api/marks/import', ['file' => UploadedFile::fake()->createWithContent('marks.csv', $csv)])
            ->assertOk()
            ->assertJsonPath('imported', 1);
        $this->assertDatabaseHas('marks', [
            'exam_id' => $exam->id,
            'student_id' => $student->id,
            'subject_id' => $subject->id,
            'obtained_mark' => 87,
        ]);

        $export = $this->get("/api/marks/export?exam_id=$exam->id&class_id=$class->id")->assertOk();
        $exportedCsv = $export->streamedContent();
        $this->assertStringContainsString('student_id,student_name,class_id,class_name', $exportedCsv);
        $this->assertStringContainsString('CSV-001', $exportedCsv);
        $this->assertStringContainsString('CSV Student', $exportedCsv);
        $this->assertStringContainsString('CSV Class', $exportedCsv);
    }

    public function test_class_marks_can_be_saved_in_one_validated_batch(): void
    {
        $this->authenticateWithExamPermission();
        $exam = Exam::query()->create(['name' => 'Class batch test']);
        $subject = Subject::query()->create(['name' => 'Class batch subject']);
        $class = SchoolClass::query()->create(['name' => 'Class batch']);
        $subject->classes()->attach($class->id);
        $otherClass = SchoolClass::query()->create(['name' => 'Other class']);
        $firstStudent = Student::query()->create(['name' => 'Same Name', 'student_id' => 'BATCH-001', 'class_id' => $class->id]);
        $secondStudent = Student::query()->create(['name' => 'Same Name', 'student_id' => 'BATCH-002', 'class_id' => $class->id]);

        $payload = [
            'exam_id' => $exam->id,
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'full_mark' => 100,
            'marks' => [
                ['student_id' => $firstStudent->id, 'obtained_mark' => 78],
                ['student_id' => $secondStudent->id, 'obtained_mark' => 84],
            ],
        ];
        $this->postJson('/api/marks/bulk', $payload)
            ->assertOk()
            ->assertJsonPath('saved', 2)
            ->assertJsonPath('created', 2);
        $this->assertDatabaseCount('marks', 2);

        $payload['marks'][0]['obtained_mark'] = 90;
        $this->postJson('/api/marks/bulk', $payload)
            ->assertOk()
            ->assertJsonPath('saved', 2)
            ->assertJsonPath('created', 0)
            ->assertJsonPath('updated', 2);
        $this->assertDatabaseCount('marks', 2);
        $this->assertDatabaseHas('marks', ['student_id' => $firstStudent->id, 'obtained_mark' => 90]);

        $payload['marks'][0]['obtained_mark'] = 101;
        $this->postJson('/api/marks/bulk', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('marks.0.obtained_mark');
        $payload['marks'][0]['obtained_mark'] = 90;
        $payload['class_id'] = $otherClass->id;
        $this->postJson('/api/marks/bulk', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('marks.0.student_id');
        $this->assertDatabaseCount('marks', 2);
        $this->assertDatabaseHas('marks', ['student_id' => $firstStudent->id, 'obtained_mark' => 90]);
    }

    public function test_exam_subject_full_marks_drive_multi_subject_student_batches(): void
    {
        $this->authenticateWithExamPermission();
        $exam = Exam::query()->create(['name' => 'First term']);
        $class = SchoolClass::query()->create(['name' => 'Class 4']);
        $student = Student::query()->create(['name' => 'Multi Subject Student', 'student_id' => 'MULTI-001', 'class_id' => $class->id]);
        $math = Subject::query()->create(['name' => 'Mathematics']);
        $drawing = Subject::query()->create(['name' => 'Drawing']);
        $unused = Subject::query()->create(['name' => 'Science']);
        $math->classes()->attach($class->id);
        $drawing->classes()->attach($class->id);

        $this->postJson('/api/exam-subject-settings', [
            'exam_id' => $exam->id,
            'subjects' => [
                ['subject_id' => $math->id, 'full_mark' => 100],
                ['subject_id' => $drawing->id, 'full_mark' => 50],
                ['subject_id' => $unused->id, 'full_mark' => null],
            ],
        ])->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/api/exam-subject-settings?exam_id='.$exam->id)
            ->assertOk()
            ->assertJsonPath('data.0.exam_id', $exam->id);

        $this->postJson('/api/marks/bulk', [
            'exam_id' => $exam->id,
            'class_id' => $class->id,
            'marks' => [
                ['student_id' => $student->id, 'subject_id' => $math->id, 'obtained_mark' => 88],
                ['student_id' => $student->id, 'subject_id' => $drawing->id, 'obtained_mark' => 42],
            ],
        ])->assertOk()->assertJsonPath('saved', 2)->assertJsonPath('created', 2);

        $this->assertDatabaseHas('marks', [
            'exam_id' => $exam->id,
            'student_id' => $student->id,
            'subject_id' => $math->id,
            'full_mark' => 100,
            'obtained_mark' => 88,
        ]);
        $this->assertDatabaseHas('marks', [
            'exam_id' => $exam->id,
            'student_id' => $student->id,
            'subject_id' => $drawing->id,
            'full_mark' => 50,
            'obtained_mark' => 42,
        ]);
        $this->assertDatabaseMissing('marks', ['student_id' => $student->id, 'subject_id' => $unused->id]);

        $this->postJson('/api/marks/bulk', [
            'exam_id' => $exam->id,
            'class_id' => $class->id,
            'marks' => [['student_id' => $student->id, 'subject_id' => $drawing->id, 'obtained_mark' => 51]],
        ])->assertUnprocessable()->assertJsonValidationErrors('marks.0.obtained_mark');

        $this->postJson('/api/marks/bulk', [
            'exam_id' => $exam->id,
            'class_id' => $class->id,
            'marks' => [['student_id' => $student->id, 'subject_id' => $unused->id, 'obtained_mark' => 40]],
        ])->assertUnprocessable()->assertJsonValidationErrors('marks.0.subject_id');
    }

    private function authenticateWithExamPermission(): void
    {
        $permission = Permission::query()->create(['name' => 'manage-exams', 'guard_name' => 'web']);
        $academicPermission = Permission::query()->create(['name' => 'manage-academic', 'guard_name' => 'web']);
        $role = Role::query()->create(['name' => 'exam-manager', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        $role->givePermissionTo($academicPermission);
        $user = User::factory()->create();
        $user->assignRole($role);

        Sanctum::actingAs($user, ['*']);
    }
}
