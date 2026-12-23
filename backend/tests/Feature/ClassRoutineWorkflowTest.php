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
        $this->postJson('/api/routines', [...$minimal, 'start_time' => '10:00', 'end_time' => '10:45', 'section_id' => $ownSection->id])->assertCreated();
        $this->postJson('/api/routines', [...$minimal, 'start_time' => '11:00', 'end_time' => '11:45', 'section_id' => $foreignSection->id])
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

    public function test_a_teacher_cannot_be_booked_twice_at_overlapping_times(): void
    {
        $this->authenticateWithRoutinePermission();
        [$class, $subject, $teacher] = $this->classSubjectTeacher();
        $otherClass = SchoolClass::query()->create(['name' => 'Class 2']);
        $otherTeacher = Teacher::query()->create(['name' => 'Fatema Begum']);
        $base = [...$this->payload($class, $subject, $teacher), 'room_no' => null];
        $this->postJson('/api/routines', $base)->assertCreated();

        $this->postJson('/api/routines', [...$base, 'class_id' => $otherClass->id, 'subject_id' => null, 'start_time' => '08:30', 'end_time' => '09:15'])
            ->assertUnprocessable()->assertJsonValidationErrors('teacher_id')
            ->assertJsonFragment(['Abdul Kader is already teaching Class 1 on Saturday 08:00–08:50.']);
        $this->postJson('/api/routines', [...$base, 'class_id' => $otherClass->id, 'subject_id' => null, 'start_time' => '07:00', 'end_time' => '10:00'])
            ->assertUnprocessable()->assertJsonValidationErrors('teacher_id');
        $this->postJson('/api/routines', [...$base, 'class_id' => $otherClass->id, 'subject_id' => null, 'start_time' => '08:10', 'end_time' => '08:20'])
            ->assertUnprocessable()->assertJsonValidationErrors('teacher_id');

        $free = [...$base, 'class_id' => $otherClass->id, 'subject_id' => null];
        $this->postJson('/api/routines', [...$free, 'start_time' => '08:50', 'end_time' => '09:40'])->assertCreated();
        $this->postJson('/api/routines', [...$free, 'start_time' => '07:00', 'end_time' => '08:00'])->assertCreated();
        $this->postJson('/api/routines', [...$free, 'day_of_week' => 'Sunday'])->assertCreated();
        $this->postJson('/api/routines', [...$free, 'class_id' => $otherClass->id, 'teacher_id' => $otherTeacher->id, 'start_time' => '08:00', 'end_time' => '08:50'])->assertCreated();
    }

    public function test_a_class_cannot_have_two_periods_at_overlapping_times_but_sections_can_run_in_parallel(): void
    {
        $this->authenticateWithRoutinePermission();
        [$class, $subject, $teacher] = $this->classSubjectTeacher();
        $otherTeacher = Teacher::query()->create(['name' => 'Fatema Begum']);
        $sectionA = Section::query()->create(['class_id' => $class->id, 'name' => 'A']);
        $sectionB = Section::query()->create(['class_id' => $class->id, 'name' => 'B']);
        $wholeClass = [...$this->payload($class, $subject, $teacher), 'room_no' => null];
        $this->postJson('/api/routines', $wholeClass)->assertCreated();

        $this->postJson('/api/routines', [...$wholeClass, 'teacher_id' => $otherTeacher->id, 'start_time' => '08:30', 'end_time' => '09:00'])
            ->assertUnprocessable()->assertJsonValidationErrors('start_time')
            ->assertJsonFragment(['Class 1 already has a period on Saturday 08:00–08:50.']);
        $this->postJson('/api/routines', [...$wholeClass, 'teacher_id' => $otherTeacher->id, 'section_id' => $sectionA->id, 'start_time' => '08:30', 'end_time' => '09:00'])
            ->assertUnprocessable()->assertJsonValidationErrors('start_time');

        $sections = [...$wholeClass, 'start_time' => '10:00', 'end_time' => '10:45'];
        $this->postJson('/api/routines', [...$sections, 'section_id' => $sectionA->id])->assertCreated();
        $this->postJson('/api/routines', [...$sections, 'section_id' => $sectionB->id, 'teacher_id' => $otherTeacher->id])->assertCreated();
        $this->postJson('/api/routines', [...$sections, 'section_id' => $sectionA->id, 'teacher_id' => $otherTeacher->id])
            ->assertUnprocessable()->assertJsonValidationErrors('start_time');
        $this->postJson('/api/routines', [...$sections, 'teacher_id' => $otherTeacher->id])
            ->assertUnprocessable()->assertJsonValidationErrors('start_time');
    }

    public function test_a_room_cannot_be_used_by_two_classes_at_overlapping_times(): void
    {
        $this->authenticateWithRoutinePermission();
        [$class, $subject, $teacher] = $this->classSubjectTeacher();
        $otherClass = SchoolClass::query()->create(['name' => 'Class 2']);
        $otherTeacher = Teacher::query()->create(['name' => 'Fatema Begum']);
        $this->postJson('/api/routines', $this->payload($class, $subject, $teacher))->assertCreated();
        $other = ['class_id' => $otherClass->id, 'teacher_id' => $otherTeacher->id, 'day_of_week' => 'Saturday', 'start_time' => '08:20', 'end_time' => '09:00'];

        $this->postJson('/api/routines', [...$other, 'room_no' => 'R1'])
            ->assertUnprocessable()->assertJsonValidationErrors('room_no')
            ->assertJsonFragment(['Room R1 is already used by Class 1 on Saturday 08:00–08:50.']);
        $this->postJson('/api/routines', [...$other, 'room_no' => 'R2'])->assertCreated();
        $this->postJson('/api/routines', [...$other, 'room_no' => null, 'start_time' => '09:10', 'end_time' => '09:50'])->assertCreated();
    }

    public function test_several_conflicts_are_reported_together(): void
    {
        $this->authenticateWithRoutinePermission();
        [$class, $subject, $teacher] = $this->classSubjectTeacher();
        $this->postJson('/api/routines', $this->payload($class, $subject, $teacher))->assertCreated();

        $this->postJson('/api/routines', $this->payload($class, $subject, $teacher))
            ->assertUnprocessable()->assertJsonValidationErrors(['teacher_id', 'start_time', 'room_no']);
        $this->assertDatabaseCount('class_routines', 1);
    }

    public function test_editing_a_routine_ignores_itself_but_not_other_routines(): void
    {
        $this->authenticateWithRoutinePermission();
        [$class, $subject, $teacher] = $this->classSubjectTeacher();
        $base = [...$this->payload($class, $subject, $teacher), 'room_no' => null];
        $first = $this->postJson('/api/routines', $base)->assertCreated()->json('id');
        $second = $this->postJson('/api/routines', [...$base, 'start_time' => '09:00', 'end_time' => '09:45'])->assertCreated()->json('id');

        $this->putJson("/api/routines/$first", [...$base, 'start_time' => '08:10', 'end_time' => '08:40', 'room_no' => 'R5'])->assertOk();
        $this->putJson("/api/routines/$first", [...$base, 'end_time' => '09:15'])->assertUnprocessable()->assertJsonValidationErrors('teacher_id');
        $this->putJson("/api/routines/$second", [...$base, 'start_time' => '08:30', 'end_time' => '09:45'])->assertUnprocessable();

        $this->assertDatabaseHas('class_routines', ['id' => $first, 'room_no' => 'R5']);
        $this->assertDatabaseHas('class_routines', ['id' => $second, 'start_time' => '09:00:00']);
    }

    public function test_an_existing_clash_does_not_block_unrelated_edits(): void
    {
        $this->authenticateWithRoutinePermission();
        [$class, $subject, $teacher] = $this->classSubjectTeacher();
        $payload = $this->payload($class, $subject, $teacher);
        $legacy = ClassRoutine::query()->create([...$payload, 'start_time' => '08:00:00', 'end_time' => '08:50:00']);
        ClassRoutine::query()->create([...$payload, 'start_time' => '08:30:00', 'end_time' => '09:15:00']);

        $this->putJson("/api/routines/$legacy->id", [...$payload, 'start_time' => '08:00:00', 'end_time' => '08:50:00'])->assertOk();
        $this->putJson("/api/routines/$legacy->id", [...$payload, 'start_time' => '08:00', 'end_time' => '08:50'])->assertOk();
        $this->putJson("/api/routines/$legacy->id", [...$payload, 'end_time' => '09:00'])->assertUnprocessable();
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

    public function test_view_only_users_can_read_routines_and_options_but_not_change_them(): void
    {
        [$class, $subject, $teacher] = $this->classSubjectTeacher();
        $teacher->update(['salary' => 55000, 'nid' => '1234567890']);
        $routine = ClassRoutine::query()->create(['class_id' => $class->id, 'subject_id' => $subject->id, 'teacher_id' => $teacher->id, 'day_of_week' => 'Sunday', 'start_time' => '09:00:00', 'end_time' => '09:45:00']);
        $permission = Permission::query()->create(['name' => 'view-routine', 'guard_name' => 'web']);
        $role = Role::query()->create(['name' => 'routine-viewer', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        $user = User::factory()->create();
        $user->assignRole($role);
        $teacher->update(['user_id' => $user->id]);
        Sanctum::actingAs($user, ['*']);

        $this->getJson('/api/routines')->assertOk()->assertJsonPath('data.0.id', $routine->id)->assertJsonMissingPath('data.0.teacher.salary');
        $this->getJson("/api/routines/$routine->id")->assertOk();
        $options = $this->getJson('/api/routine-options')->assertOk()
            ->assertJsonPath('classes.0.name', 'Class 1')
            ->assertJsonPath('teachers.0.name', 'Abdul Kader')
            ->assertJsonStructure(['classes', 'sections', 'subjects', 'teachers', 'academic_years']);
        $this->assertStringNotContainsString('55000', $options->getContent());
        $this->assertStringNotContainsString('1234567890', $options->getContent());

        $payload = ['class_id' => $class->id, 'subject_id' => $subject->id, 'teacher_id' => $teacher->id, 'day_of_week' => 'Monday', 'start_time' => '10:00', 'end_time' => '10:45'];
        $this->postJson('/api/routines', $payload)->assertForbidden();
        $this->putJson("/api/routines/$routine->id", $payload)->assertForbidden();
        $this->deleteJson("/api/routines/$routine->id")->assertForbidden();
        $this->getJson('/api/classes')->assertForbidden();
    }

    public function test_view_only_teacher_sees_only_their_own_periods(): void
    {
        [$class, $subject, $teacher] = $this->classSubjectTeacher();
        $colleague = Teacher::query()->create(['name' => 'Colleague']);
        $make = fn (Teacher $who, string $day) => ClassRoutine::query()->create(['class_id' => $class->id, 'subject_id' => $subject->id, 'teacher_id' => $who->id, 'day_of_week' => $day, 'start_time' => '09:00:00', 'end_time' => '09:45:00']);
        $mine = $make($teacher, 'Sunday');
        $theirs = $make($colleague, 'Monday');
        $permission = Permission::query()->create(['name' => 'view-routine', 'guard_name' => 'web']);
        $role = Role::query()->create(['name' => 'routine-viewer', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        $user = User::factory()->create(['email' => 'Kader@School.test']);
        $user->assignRole($role);
        Sanctum::actingAs($user, ['*']);

        $this->getJson('/api/routines')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/routine-options')->assertOk()->assertJsonPath('my_teacher_id', 0)->assertJsonCount(0, 'teachers');

        $teacher->update(['email' => 'kader@school.test']);
        $this->getJson('/api/routines')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $mine->id);
        $this->getJson('/api/routines?teacher_id='.$colleague->id)->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $mine->id);
        $this->getJson("/api/routines/$mine->id")->assertOk();
        $this->getJson("/api/routines/$theirs->id")->assertForbidden();
        $this->getJson('/api/routine-options')->assertOk()->assertJsonPath('my_teacher_id', $teacher->id)->assertJsonCount(1, 'teachers');

        $teacher->update(['user_id' => User::factory()->create()->id]);
        $this->getJson('/api/routines')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_routine_managers_still_see_every_teachers_periods(): void
    {
        [$class, $subject, $teacher] = $this->classSubjectTeacher();
        $other = Teacher::query()->create(['name' => 'Other']);
        foreach ([[$teacher, 'Sunday'], [$other, 'Monday']] as [$who, $day]) {
            ClassRoutine::query()->create(['class_id' => $class->id, 'subject_id' => $subject->id, 'teacher_id' => $who->id, 'day_of_week' => $day, 'start_time' => '09:00:00', 'end_time' => '09:45:00']);
        }
        $this->authenticateWithRoutinePermission();

        $this->getJson('/api/routines')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/api/routine-options')->assertOk()->assertJsonPath('my_teacher_id', null)->assertJsonCount(2, 'teachers');
    }

    public function test_users_without_any_routine_permission_cannot_read_routines(): void
    {
        Sanctum::actingAs(User::factory()->create(), ['*']);

        $this->getJson('/api/routines')->assertForbidden();
        $this->getJson('/api/routine-options')->assertForbidden();
    }

    public function test_seeded_teacher_role_can_view_but_not_manage_routines(): void
    {
        $this->seed(DatabaseSeeder::class);
        $teacher = User::query()->where('email', 'teacher@school.test')->firstOrFail();

        $this->assertTrue($teacher->can('view-routine'));
        $this->assertFalse($teacher->can('manage-routine'));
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
