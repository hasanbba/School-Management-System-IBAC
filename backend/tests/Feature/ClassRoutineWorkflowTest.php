<?php

namespace Tests\Feature;

use App\Models\ClassRoutine;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ClassRoutineWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_routine_endpoints_require_authentication_and_manage_routine_permission(): void
    {
        $this->getJson('/api/routines')->assertUnauthorized();

        Sanctum::actingAs(User::factory()->create(), ['*']);
        $this->getJson('/api/routines')->assertForbidden();
        $this->postJson('/api/routines', [])->assertForbidden();
        $this->deleteJson('/api/routines/1')->assertForbidden();
    }

    public function test_seeded_teacher_role_can_manage_routines_but_accountant_cannot(): void
    {
        $this->seed(DatabaseSeeder::class);

        Sanctum::actingAs(User::query()->where('email', 'teacher@school.test')->firstOrFail(), ['*']);
        $this->getJson('/api/routines')->assertOk();

        Sanctum::actingAs(User::query()->where('email', 'accountant@school.test')->firstOrFail(), ['*']);
        $this->getJson('/api/routines')->assertForbidden();
    }

    public function test_routine_can_be_created_with_class_subject_and_teacher(): void
    {
        $this->authenticateWithRoutinePermission();
        [$class, $subject, $teacher] = $this->classSubjectTeacher();

        $this->postJson('/api/routines', $this->payload($class, $subject, $teacher))
            ->assertCreated()
            ->assertJsonPath('day_of_week', 'Saturday')
            ->assertJsonPath('school_class.name', 'Class 1')
            ->assertJsonPath('subject.name', 'Bangla')
            ->assertJsonPath('teacher.name', 'Abdul Kader');

        $this->assertDatabaseHas('class_routines', ['class_id' => $class->id, 'subject_id' => $subject->id, 'teacher_id' => $teacher->id, 'room_no' => 'R1']);
    }

    public function test_subject_and_teacher_are_optional_and_section_must_belong_to_the_class(): void
    {
        $this->authenticateWithRoutinePermission();
        [$class] = $this->classSubjectTeacher();
        $otherClass = SchoolClass::query()->create(['name' => 'Class 2']);
        $ownSection = Section::query()->create(['class_id' => $class->id, 'name' => 'A']);
        $foreignSection = Section::query()->create(['class_id' => $otherClass->id, 'name' => 'A']);
        $minimal = ['class_id' => $class->id, 'day_of_week' => 'Sunday', 'start_time' => '09:00', 'end_time' => '09:45'];

        $this->postJson('/api/routines', $minimal)->assertCreated()->assertJsonPath('subject', null)->assertJsonPath('teacher', null);
        $this->postJson('/api/routines', [...$minimal, 'section_id' => $ownSection->id])->assertCreated();
        $this->postJson('/api/routines', [...$minimal, 'section_id' => $foreignSection->id])
            ->assertUnprocessable()->assertJsonValidationErrors('section_id');
        $this->assertDatabaseCount('class_routines', 2);
    }

    public function test_routine_validation_rejects_bad_days_times_and_references(): void
    {
        $this->authenticateWithRoutinePermission();
        [$class, $subject, $teacher] = $this->classSubjectTeacher();
        $valid = $this->payload($class, $subject, $teacher);

        $this->postJson('/api/routines', [])
            ->assertUnprocessable()->assertJsonValidationErrors(['class_id', 'day_of_week', 'start_time', 'end_time']);
        $this->postJson('/api/routines', [...$valid, 'day_of_week' => 'Friday'])->assertUnprocessable()->assertJsonValidationErrors('day_of_week');
        $this->postJson('/api/routines', [...$valid, 'start_time' => '25:00'])->assertUnprocessable()->assertJsonValidationErrors('start_time');
        $this->postJson('/api/routines', [...$valid, 'start_time' => '09:00', 'end_time' => '08:00'])->assertUnprocessable()->assertJsonValidationErrors('end_time');
        $this->postJson('/api/routines', [...$valid, 'start_time' => '09:00', 'end_time' => '09:00'])->assertUnprocessable()->assertJsonValidationErrors('end_time');
        $this->postJson('/api/routines', [...$valid, 'class_id' => 9999])->assertUnprocessable()->assertJsonValidationErrors('class_id');
        $this->postJson('/api/routines', [...$valid, 'teacher_id' => 9999])->assertUnprocessable()->assertJsonValidationErrors('teacher_id');
        $this->postJson('/api/routines', [...$valid, 'subject_id' => 9999])->assertUnprocessable()->assertJsonValidationErrors('subject_id');
        $this->assertDatabaseCount('class_routines', 0);
    }

    public function test_subject_must_be_assigned_to_the_routine_class(): void
    {
        $this->authenticateWithRoutinePermission();
        [$class, , $teacher] = $this->classSubjectTeacher();
        $unassigned = Subject::query()->create(['name' => 'Drawing']);

        $this->postJson('/api/routines', $this->payload($class, $unassigned, $teacher))
            ->assertUnprocessable()->assertJsonValidationErrors('subject_id');
        $this->assertDatabaseCount('class_routines', 0);
    }

    public function test_routine_times_accept_seconds(): void
    {
        $this->authenticateWithRoutinePermission();
        [$class, $subject, $teacher] = $this->classSubjectTeacher();

        $this->postJson('/api/routines', [...$this->payload($class, $subject, $teacher), 'start_time' => '08:00:00', 'end_time' => '08:50:00'])->assertCreated();
    }

    public function test_routine_can_be_viewed_updated_and_deleted(): void
    {
        $this->authenticateWithRoutinePermission();
        [$class, $subject, $teacher] = $this->classSubjectTeacher();
        $routine = $this->postJson('/api/routines', $this->payload($class, $subject, $teacher))->assertCreated();
        $id = $routine->json('id');
        $otherTeacher = Teacher::query()->create(['name' => 'Fatema Begum']);

        $this->getJson("/api/routines/$id")->assertOk()->assertJsonPath('room_no', 'R1');
        $this->putJson("/api/routines/$id", [...$this->payload($class, $subject, $teacher), 'teacher_id' => $otherTeacher->id, 'room_no' => 'R9'])
            ->assertOk()->assertJsonPath('teacher.name', 'Fatema Begum')->assertJsonPath('room_no', 'R9');
        $this->putJson("/api/routines/$id", [...$this->payload($class, $subject, $teacher), 'day_of_week' => 'Friday'])
            ->assertUnprocessable()->assertJsonValidationErrors('day_of_week');
        $this->assertDatabaseHas('class_routines', ['id' => $id, 'teacher_id' => $otherTeacher->id, 'day_of_week' => 'Saturday']);

        $this->deleteJson("/api/routines/$id")->assertOk();
        $this->assertDatabaseMissing('class_routines', ['id' => $id]);
        $this->getJson("/api/routines/$id")->assertNotFound();
    }

    public function test_routines_can_be_filtered_by_class_day_and_teacher(): void
    {
        $this->authenticateWithRoutinePermission();
        [$class, $subject, $teacher] = $this->classSubjectTeacher();
        $otherClass = SchoolClass::query()->create(['name' => 'Class 2']);
        $otherTeacher = Teacher::query()->create(['name' => 'Fatema Begum']);
        ClassRoutine::query()->create(['class_id' => $class->id, 'subject_id' => $subject->id, 'teacher_id' => $teacher->id, 'day_of_week' => 'Saturday', 'start_time' => '08:00', 'end_time' => '08:45']);
        ClassRoutine::query()->create(['class_id' => $class->id, 'teacher_id' => $otherTeacher->id, 'day_of_week' => 'Monday', 'start_time' => '09:00', 'end_time' => '09:45']);
        ClassRoutine::query()->create(['class_id' => $otherClass->id, 'day_of_week' => 'Saturday', 'start_time' => '08:00', 'end_time' => '08:45']);

        $this->getJson('/api/routines')->assertOk()->assertJsonCount(3, 'data');
        $this->getJson("/api/routines?class_id=$class->id")->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/api/routines?day_of_week=Saturday')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson("/api/routines?class_id=$class->id&day_of_week=Monday")->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.teacher.name', 'Fatema Begum');
        $this->getJson("/api/routines?teacher_id=$teacher->id")->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.subject.name', 'Bangla');
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(SchoolClass $class, Subject $subject, Teacher $teacher): array
    {
        return [
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'day_of_week' => 'Saturday',
            'start_time' => '08:00',
            'end_time' => '08:50',
            'room_no' => 'R1',
        ];
    }

    /**
     * @return array{0: SchoolClass, 1: Subject, 2: Teacher}
     */
    private function classSubjectTeacher(): array
    {
        $class = SchoolClass::query()->create(['name' => 'Class 1']);
        $subject = Subject::query()->create(['name' => 'Bangla']);
        $subject->classes()->attach($class->id);
        $teacher = Teacher::query()->create(['name' => 'Abdul Kader']);

        return [$class, $subject, $teacher];
    }

    private function authenticateWithRoutinePermission(): User
    {
        $permission = Permission::query()->create(['name' => 'manage-routine', 'guard_name' => 'web']);
        $role = Role::query()->create(['name' => 'routine-manager', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        $user = User::factory()->create();
        $user->assignRole($role);

        Sanctum::actingAs($user, ['*']);

        return $user;
    }
}
