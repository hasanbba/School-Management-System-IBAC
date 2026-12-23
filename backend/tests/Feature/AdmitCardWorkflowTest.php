<?php

namespace Tests\Feature;

use App\Models\Exam;
use App\Models\ExamSchedule;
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

class AdmitCardWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_admit_card_endpoints_require_authentication_and_manage_exams_permission(): void
    {
        $this->getJson('/api/admit-cards/options')->assertUnauthorized();
        $this->getJson('/api/admit-cards/students')->assertUnauthorized();

        Sanctum::actingAs(User::factory()->create(), ['*']);
        $this->getJson('/api/admit-cards/options')->assertForbidden();
        $this->getJson('/api/admit-cards/students?exam_id=1&class_id=all')->assertForbidden();
    }

    public function test_options_list_exams_classes_sections_and_school_details(): void
    {
        $this->authenticateWithExamPermission();
        SchoolSetting::query()->create(['school_name' => 'Bright Future School', 'address' => 'Dhaka', 'phone' => '01700000000', 'section_enabled' => true]);
        Exam::query()->create(['name' => 'Midterm', 'start_date' => '2026-03-01']);
        Exam::query()->create(['name' => 'Final', 'start_date' => '2026-11-01']);
        $classTwo = SchoolClass::query()->create(['name' => 'Class 2', 'sort_order' => 2]);
        $classOne = SchoolClass::query()->create(['name' => 'Class 1', 'sort_order' => 1]);
        Section::query()->create(['class_id' => $classOne->id, 'name' => 'A']);

        $this->getJson('/api/admit-cards/options')
            ->assertOk()
            ->assertJsonPath('exams.0.name', 'Final')
            ->assertJsonPath('exams.1.name', 'Midterm')
            ->assertJsonPath('classes.0.id', $classOne->id)
            ->assertJsonPath('classes.1.id', $classTwo->id)
            ->assertJsonCount(1, 'sections')
            ->assertJsonPath('school.name', 'Bright Future School')
            ->assertJsonPath('school.address', 'Dhaka')
            ->assertJsonPath('school.section_enabled', true);
    }

    public function test_options_fall_back_to_defaults_without_settings_and_hide_sections_when_disabled(): void
    {
        $this->authenticateWithExamPermission();
        $class = SchoolClass::query()->create(['name' => 'Class 1']);
        Section::query()->create(['class_id' => $class->id, 'name' => 'A']);

        $this->getJson('/api/admit-cards/options')
            ->assertOk()
            ->assertJsonPath('school.name', 'SchoolERP')
            ->assertJsonPath('school.section_enabled', false)
            ->assertJsonCount(0, 'sections');
    }

    public function test_students_endpoint_validates_its_filters(): void
    {
        $this->authenticateWithExamPermission();
        $exam = Exam::query()->create(['name' => 'Midterm']);

        $this->getJson('/api/admit-cards/students')->assertUnprocessable()->assertJsonValidationErrors(['exam_id', 'class_id']);
        $this->getJson('/api/admit-cards/students?exam_id=9999&class_id=all')->assertUnprocessable()->assertJsonValidationErrors('exam_id');
        $this->getJson("/api/admit-cards/students?exam_id=$exam->id&class_id=9999")->assertUnprocessable()->assertJsonValidationErrors('class_id');
        $this->getJson("/api/admit-cards/students?exam_id=$exam->id&class_id=abc")->assertUnprocessable()->assertJsonValidationErrors('class_id');
        $this->getJson("/api/admit-cards/students?exam_id=$exam->id&class_id=all&section_id=9999")->assertUnprocessable()->assertJsonValidationErrors('section_id');
    }

    public function test_students_for_a_class_are_active_only_and_ordered_by_roll_number(): void
    {
        $this->authenticateWithExamPermission();
        $exam = Exam::query()->create(['name' => 'Midterm']);
        $class = SchoolClass::query()->create(['name' => 'Class 1']);
        $this->student('Roll Ten', $class, '10');
        $this->student('Roll Two', $class, '2');
        $this->student('Roll One', $class, '1');
        $this->student('Letter B', $class, 'B1');
        $this->student('Letter A', $class, 'A1');
        $this->student('No Roll', $class, null);
        $this->student('Inactive', $class, '3', 'inactive');
        $this->student('Trashed', $class, '4')->delete();
        $this->student('Other Class', SchoolClass::query()->create(['name' => 'Class 2']), '1');

        $response = $this->getJson("/api/admit-cards/students?exam_id=$exam->id&class_id=$class->id")
            ->assertOk()
            ->assertJsonPath('exam.name', 'Midterm')
            ->assertJsonPath('class.name', 'Class 1');

        $names = collect($response->json('students'))->pluck('name');
        $this->assertSame(['Roll One', 'Roll Two', 'Roll Ten'], $names->take(3)->all());
        $this->assertEqualsCanonicalizing(['Letter A', 'Letter B', 'No Roll'], $names->slice(3)->values()->all());
        $this->assertCount(6, $response->json('students'));
        $this->assertSame('Class 1', $response->json('students.0.school_class.name'));
    }

    public function test_all_classes_returns_every_active_student_grouped_by_class(): void
    {
        $this->authenticateWithExamPermission();
        $exam = Exam::query()->create(['name' => 'Midterm']);
        $first = SchoolClass::query()->create(['name' => 'Class 1']);
        $second = SchoolClass::query()->create(['name' => 'Class 2']);
        $this->student('Second Class', $second, '1');
        $this->student('First Class', $first, '1');
        $this->student('Inactive', $first, '2', 'inactive');

        $response = $this->getJson("/api/admit-cards/students?exam_id=$exam->id&class_id=all")->assertOk()->assertJsonPath('class', null);

        $this->assertSame(['First Class', 'Second Class'], collect($response->json('students'))->pluck('name')->all());
    }

    public function test_section_filter_limits_students_and_keeps_shared_schedules(): void
    {
        $this->authenticateWithExamPermission();
        $exam = Exam::query()->create(['name' => 'Midterm']);
        $class = SchoolClass::query()->create(['name' => 'Class 1']);
        $sectionA = Section::query()->create(['class_id' => $class->id, 'name' => 'A']);
        $sectionB = Section::query()->create(['class_id' => $class->id, 'name' => 'B']);
        $this->student('In A', $class, '1', 'active', $sectionA);
        $this->student('In B', $class, '2', 'active', $sectionB);
        $math = Subject::query()->create(['name' => 'Math']);
        $this->schedule($exam, $class, $math, '2026-03-01');
        $this->schedule($exam, $class, $math, '2026-03-02', $sectionA);
        $this->schedule($exam, $class, $math, '2026-03-03', $sectionB);

        $response = $this->getJson("/api/admit-cards/students?exam_id=$exam->id&class_id=$class->id&section_id=$sectionA->id")->assertOk();

        $this->assertSame(['In A'], collect($response->json('students'))->pluck('name')->all());
        $this->assertSame(['2026-03-01', '2026-03-02'], collect($response->json('schedules'))->pluck('exam_date')->all());
        $this->getJson("/api/admit-cards/students?exam_id=$exam->id&class_id=$class->id")->assertOk()->assertJsonCount(2, 'students')->assertJsonCount(3, 'schedules');
    }

    public function test_schedules_are_limited_to_the_exam_and_class_and_sorted_by_date_and_time(): void
    {
        $this->authenticateWithExamPermission();
        $exam = Exam::query()->create(['name' => 'Midterm']);
        $otherExam = Exam::query()->create(['name' => 'Final']);
        $class = SchoolClass::query()->create(['name' => 'Class 1']);
        $otherClass = SchoolClass::query()->create(['name' => 'Class 2']);
        $math = Subject::query()->create(['name' => 'Math']);
        $english = Subject::query()->create(['name' => 'English']);
        $this->schedule($exam, $class, $english, '2026-03-02', null, '10:00');
        $this->schedule($exam, $class, $math, '2026-03-02', null, '09:00');
        $this->schedule($exam, $class, $math, '2026-03-01');
        $this->schedule($exam, $otherClass, $math, '2026-03-01');
        $this->schedule($otherExam, $class, $math, '2026-03-01');

        $response = $this->getJson("/api/admit-cards/students?exam_id=$exam->id&class_id=$class->id")->assertOk()->assertJsonCount(3, 'schedules');

        $this->assertSame(['2026-03-01', '2026-03-02', '2026-03-02'], collect($response->json('schedules'))->pluck('exam_date')->all());
        $this->assertSame(['Math', 'Math', 'English'], collect($response->json('schedules'))->pluck('subject.name')->all());
        $this->getJson("/api/admit-cards/students?exam_id=$exam->id&class_id=all")->assertOk()->assertJsonCount(4, 'schedules');
    }

    private function student(string $name, SchoolClass $class, ?string $roll, string $status = 'active', ?Section $section = null): Student
    {
        return Student::query()->create(['name' => $name, 'class_id' => $class->id, 'roll_no' => $roll, 'status' => $status, 'section_id' => $section?->id]);
    }

    private function schedule(Exam $exam, SchoolClass $class, Subject $subject, string $date, ?Section $section = null, string $start = '09:00'): ExamSchedule
    {
        return ExamSchedule::query()->create([
            'exam_id' => $exam->id,
            'class_id' => $class->id,
            'section_id' => $section?->id,
            'subject_id' => $subject->id,
            'exam_date' => $date,
            'start_time' => $start,
            'end_time' => '11:00',
        ]);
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
