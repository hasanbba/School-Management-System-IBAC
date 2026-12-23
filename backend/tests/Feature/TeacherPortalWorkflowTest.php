<?php

namespace Tests\Feature;

use App\Models\ClassRoutine;
use App\Models\Notice;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeacherAttendance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TeacherPortalWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-24 10:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_portal_requires_authentication_and_a_linked_teacher(): void
    {
        $this->getJson('/api/teacher-portal/me')->assertUnauthorized();

        Sanctum::actingAs(User::factory()->create(), ['*']);
        $this->getJson('/api/teacher-portal/me')->assertNotFound();
    }

    public function test_portal_shows_the_teachers_own_profile_routine_attendance_and_notices(): void
    {
        $user = User::factory()->create(['email' => 'kader@example.com']);
        $teacher = Teacher::query()->create(['name' => 'Abdul Kader', 'email' => 'kader@example.com', 'designation' => 'Senior Teacher', 'salary' => 61000, 'nid' => '9988776655', 'address' => 'Secret street']);
        $colleague = Teacher::query()->create(['name' => 'Colleague']);
        $class = SchoolClass::query()->create(['name' => 'Class 5']);
        $subject = Subject::query()->create(['name' => 'Math']);
        $period = fn (Teacher $who, string $day, string $start) => ClassRoutine::query()->create(['class_id' => $class->id, 'subject_id' => $subject->id, 'teacher_id' => $who->id, 'day_of_week' => $day, 'start_time' => $start, 'end_time' => '23:00:00']);
        $period($teacher, 'Monday', '09:00:00');
        $period($teacher, 'Thursday', '11:00:00');
        $period($teacher, 'Thursday', '08:00:00');
        $period($colleague, 'Sunday', '09:00:00');
        TeacherAttendance::query()->create(['teacher_id' => $teacher->id, 'date' => '2026-12-01', 'status' => 'present']);
        TeacherAttendance::query()->create(['teacher_id' => $teacher->id, 'date' => '2026-12-02', 'status' => 'present']);
        TeacherAttendance::query()->create(['teacher_id' => $teacher->id, 'date' => '2026-12-03', 'status' => 'leave']);
        TeacherAttendance::query()->create(['teacher_id' => $teacher->id, 'date' => '2026-11-30', 'status' => 'absent']);
        TeacherAttendance::query()->create(['teacher_id' => $colleague->id, 'date' => '2026-12-04', 'status' => 'absent']);
        foreach ([['For all', 'all'], ['For staff', 'teachers'], ['For students', 'students']] as [$title, $target]) {
            Notice::query()->create(['title' => $title, 'body' => 'Body', 'is_published' => true, 'target' => $target]);
        }
        Sanctum::actingAs($user, ['*']);

        $response = $this->getJson('/api/teacher-portal/me')->assertOk()
            ->assertJsonPath('teacher.name', 'Abdul Kader')
            ->assertJsonPath('today', 'Thursday')
            ->assertJsonCount(3, 'routines')
            ->assertJsonPath('classes', ['Class 5'])
            ->assertJsonPath('attendance.present', 2)
            ->assertJsonPath('attendance.leave', 1)
            ->assertJsonPath('attendance.absent', 0);

        $this->assertSame(['Monday', 'Thursday', 'Thursday'], collect($response->json('routines'))->pluck('day_of_week')->all());
        $this->assertSame(['08:00:00', '11:00:00'], collect($response->json('routines'))->where('day_of_week', 'Thursday')->pluck('start_time')->values()->all());
        $this->assertEqualsCanonicalizing(['For all', 'For staff'], collect($response->json('notices'))->pluck('title')->all());
        $body = $response->getContent();
        foreach (['61000', '9988776655', 'Secret street', 'Colleague'] as $private) {
            $this->assertStringNotContainsString($private, $body);
        }
    }

    public function test_portal_prefers_the_linked_user_over_an_email_match(): void
    {
        $user = User::factory()->create(['email' => 'shared@example.com']);
        Teacher::query()->create(['name' => 'Email Match', 'email' => 'shared@example.com']);
        Teacher::query()->create(['name' => 'Linked One', 'email' => 'other@example.com', 'user_id' => $user->id]);
        Sanctum::actingAs($user, ['*']);

        $this->getJson('/api/teacher-portal/me')->assertOk()->assertJsonPath('teacher.name', 'Linked One');
    }
}
