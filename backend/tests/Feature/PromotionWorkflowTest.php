<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PromotionWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private AcademicYear $fromYear;

    private AcademicYear $toYear;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fromYear = AcademicYear::query()->create(['name' => '2026', 'start_date' => '2026-01-01', 'end_date' => '2026-12-31']);
        $this->toYear = AcademicYear::query()->create(['name' => '2027', 'start_date' => '2027-01-01', 'end_date' => '2027-12-31']);
    }

    public function test_promotion_requires_authentication_and_manage_students_permission(): void
    {
        $this->postJson('/api/promote', $this->payload())->assertUnauthorized();

        Sanctum::actingAs(User::factory()->create(), ['*']);
        $this->postJson('/api/promote', $this->payload())->assertForbidden();
    }

    public function test_promotion_requires_two_different_existing_academic_years(): void
    {
        $this->authenticateWithStudentPermission();

        $this->postJson('/api/promote', [])->assertUnprocessable()->assertJsonValidationErrors(['from_year_id', 'to_year_id']);
        $this->postJson('/api/promote', ['from_year_id' => $this->fromYear->id, 'to_year_id' => $this->fromYear->id])
            ->assertUnprocessable()->assertJsonValidationErrors('to_year_id');
        $this->postJson('/api/promote', [...$this->payload(), 'class_id' => 9999])
            ->assertUnprocessable()->assertJsonValidationErrors('class_id');
    }

    public function test_student_moves_to_the_next_class_in_sort_order_with_a_new_student_id(): void
    {
        $this->authenticateWithStudentPermission();
        [$from, $to] = $this->classesForBothYears(['1', '2', '3']);
        $student = Student::query()->create([
            'name' => 'Promoted', 'name_bangla' => 'প্রমোটেড', 'gender' => 'Female', 'class_id' => $from['1']->id,
            'academic_year_id' => $this->fromYear->id, 'roll_no' => '5', 'status' => 'active',
        ]);

        $this->postJson('/api/promote', $this->payload())->assertOk()->assertJsonPath('promoted', 1)->assertJsonPath('already_promoted', 0);

        $promoted = Student::query()->where('academic_year_id', $this->toYear->id)->firstOrFail();
        $this->assertSame($to['2']->id, $promoted->class_id);
        $this->assertSame('2027-P'.str_pad((string) $student->id, 6, '0', STR_PAD_LEFT), $promoted->student_id);
        $this->assertSame('Promoted', $promoted->name);
        $this->assertSame('প্রমোটেড', $promoted->name_bangla);
        $this->assertSame('Female', $promoted->gender);
        $this->assertNull($promoted->roll_no);

        $original = $student->fresh();
        $this->assertSame($from['1']->id, $original->class_id);
        $this->assertSame($this->fromYear->id, $original->academic_year_id);
        $this->assertSame('5', $original->roll_no);
    }

    public function test_guardian_is_copied_and_the_portal_login_follows_the_student(): void
    {
        $this->authenticateWithStudentPermission();
        [$from] = $this->classesForBothYears(['1', '2']);
        $portalUser = User::factory()->create();
        $student = Student::query()->create(['name' => 'Linked', 'class_id' => $from['1']->id, 'academic_year_id' => $this->fromYear->id, 'user_id' => $portalUser->id]);
        $student->guardian()->create(['father_name' => 'Linked Father', 'guardian_phone' => '01700000000']);

        $this->postJson('/api/promote', $this->payload())->assertOk()->assertJsonPath('promoted', 1);

        $promoted = Student::query()->where('academic_year_id', $this->toYear->id)->firstOrFail();
        $this->assertSame($portalUser->id, $promoted->user_id);
        $this->assertSame('Linked Father', $promoted->guardian->father_name);
        $this->assertSame('01700000000', $promoted->guardian->guardian_phone);
        $this->assertNotSame($student->guardian->id, $promoted->guardian->id);
        $this->assertSame($portalUser->id, $student->fresh()->user_id);
    }

    public function test_portal_switches_to_the_promoted_record_and_rerunning_backfills_the_link(): void
    {
        $this->authenticateWithStudentPermission();
        [$from] = $this->classesForBothYears(['1', '2']);
        $portalUser = User::factory()->create();
        $student = Student::query()->create(['name' => 'Linked', 'class_id' => $from['1']->id, 'academic_year_id' => $this->fromYear->id]);
        $this->postJson('/api/promote', $this->payload())->assertOk()->assertJsonPath('promoted', 1);
        $promoted = Student::query()->where('academic_year_id', $this->toYear->id)->firstOrFail();
        $this->assertNull($promoted->user_id);

        $student->update(['user_id' => $portalUser->id]);
        $this->postJson('/api/promote', $this->payload())->assertOk()->assertJsonPath('promoted', 0)->assertJsonPath('already_promoted', 1);
        $this->assertSame($portalUser->id, $promoted->fresh()->user_id);

        Sanctum::actingAs($portalUser, ['*']);
        $this->getJson('/api/portal/me')->assertOk()
            ->assertJsonPath('student.id', $promoted->id)
            ->assertJsonPath('student.academic_year_id', $this->toYear->id);
    }

    public function test_siblings_stay_separate_children_while_a_promoted_record_replaces_its_predecessor(): void
    {
        $this->authenticateWithStudentPermission();
        [$from] = $this->classesForBothYears(['1', '2']);
        $guardian = User::factory()->create();
        $one = Student::query()->create(['name' => 'Aaa', 'class_id' => $from['1']->id, 'academic_year_id' => $this->fromYear->id, 'user_id' => $guardian->id]);
        $two = Student::query()->create(['name' => 'Bbb', 'class_id' => $from['1']->id, 'academic_year_id' => $this->fromYear->id, 'user_id' => $guardian->id]);
        $this->postJson('/api/promote', array_merge($this->payload(), ['class_id' => $from['1']->id]))->assertOk()->assertJsonPath('promoted', 2);

        $promotedOne = Student::query()->where('promoted_from_id', $one->id)->firstOrFail();
        $this->assertSame($guardian->id, $promotedOne->user_id);

        Sanctum::actingAs($guardian, ['*']);
        $children = $this->getJson('/api/portal/me')->assertOk()->assertJsonCount(2, 'children')->json('children');
        $this->assertSame(['Aaa', 'Bbb'], array_column($children, 'name'));
        $this->assertEqualsCanonicalizing(
            [$promotedOne->id, Student::query()->where('promoted_from_id', $two->id)->value('id')],
            array_column($children, 'id'),
        );
        $this->getJson("/api/portal/me?student_id=$one->id")->assertNotFound();
    }

    public function test_section_is_matched_by_name_in_the_target_class(): void
    {
        $this->authenticateWithStudentPermission();
        [$from, $to] = $this->classesForBothYears(['1', '2']);
        $sectionA = Section::query()->create(['class_id' => $from['1']->id, 'name' => 'A']);
        $sectionB = Section::query()->create(['class_id' => $from['1']->id, 'name' => 'B']);
        $targetA = Section::query()->create(['class_id' => $to['2']->id, 'name' => 'A']);
        Student::query()->create(['name' => 'In A', 'class_id' => $from['1']->id, 'section_id' => $sectionA->id, 'academic_year_id' => $this->fromYear->id]);
        Student::query()->create(['name' => 'In B', 'class_id' => $from['1']->id, 'section_id' => $sectionB->id, 'academic_year_id' => $this->fromYear->id]);
        Student::query()->create(['name' => 'No section', 'class_id' => $from['1']->id, 'academic_year_id' => $this->fromYear->id]);

        $this->postJson('/api/promote', $this->payload())->assertOk()->assertJsonPath('promoted', 3);

        $promoted = Student::query()->where('academic_year_id', $this->toYear->id)->get()->keyBy('name');
        $this->assertSame($targetA->id, $promoted['In A']->section_id);
        $this->assertNull($promoted['In B']->section_id);
        $this->assertNull($promoted['No section']->section_id);
    }

    public function test_students_in_the_last_class_stay_in_the_same_named_class(): void
    {
        $this->authenticateWithStudentPermission();
        [$from, $to] = $this->classesForBothYears(['4', '5']);
        Student::query()->create(['name' => 'Final Year', 'class_id' => $from['5']->id, 'academic_year_id' => $this->fromYear->id]);

        $this->postJson('/api/promote', $this->payload())->assertOk()->assertJsonPath('promoted', 1);

        $this->assertSame($to['5']->id, Student::query()->where('academic_year_id', $this->toYear->id)->value('class_id'));
    }

    public function test_class_filter_promotes_only_that_class_and_skips_trashed_students(): void
    {
        $this->authenticateWithStudentPermission();
        [$from] = $this->classesForBothYears(['1', '2', '3']);
        Student::query()->create(['name' => 'Class One', 'class_id' => $from['1']->id, 'academic_year_id' => $this->fromYear->id]);
        Student::query()->create(['name' => 'Class Two', 'class_id' => $from['2']->id, 'academic_year_id' => $this->fromYear->id]);
        Student::query()->create(['name' => 'Trashed', 'class_id' => $from['1']->id, 'academic_year_id' => $this->fromYear->id])->delete();

        $this->postJson('/api/promote', [...$this->payload(), 'class_id' => $from['1']->id])
            ->assertOk()->assertJsonPath('promoted', 1);

        $this->assertSame(['Class One'], Student::query()->where('academic_year_id', $this->toYear->id)->pluck('name')->all());
    }

    public function test_running_promotion_twice_does_not_create_duplicates(): void
    {
        $this->authenticateWithStudentPermission();
        [$from] = $this->classesForBothYears(['1', '2']);
        Student::query()->create(['name' => 'Once', 'class_id' => $from['1']->id, 'academic_year_id' => $this->fromYear->id]);
        Student::query()->create(['name' => 'Twice', 'class_id' => $from['1']->id, 'academic_year_id' => $this->fromYear->id]);

        $this->postJson('/api/promote', $this->payload())->assertOk()->assertJsonPath('promoted', 2);
        $this->postJson('/api/promote', $this->payload())->assertOk()->assertJsonPath('promoted', 0)->assertJsonPath('already_promoted', 2);

        $this->assertDatabaseCount('students', 4);
    }

    public function test_promotion_with_no_students_reports_zero(): void
    {
        $this->authenticateWithStudentPermission();
        $this->classesForBothYears(['1', '2']);

        $this->postJson('/api/promote', $this->payload())->assertOk()->assertJsonPath('promoted', 0)->assertJsonPath('already_promoted', 0);
    }

    public function test_promotion_fails_without_changes_when_the_target_year_has_no_matching_class(): void
    {
        $this->authenticateWithStudentPermission();
        [$from] = $this->classesForBothYears(['1', '2']);
        $orphan = SchoolClass::query()->create(['name' => 'Special', 'academic_year_id' => $this->fromYear->id, 'sort_order' => 9]);
        Student::query()->create(['name' => 'Good', 'class_id' => $from['1']->id, 'academic_year_id' => $this->fromYear->id]);
        Student::query()->create(['name' => 'Orphan', 'class_id' => $orphan->id, 'academic_year_id' => $this->fromYear->id]);

        $this->postJson('/api/promote', $this->payload())->assertUnprocessable()->assertJsonValidationErrors('to_year_id');

        $this->assertDatabaseCount('students', 2);
        $this->assertSame(0, Student::query()->where('academic_year_id', $this->toYear->id)->count());
    }

    public function test_promotion_rejects_students_whose_class_belongs_to_another_year(): void
    {
        $this->authenticateWithStudentPermission();
        $this->classesForBothYears(['1', '2']);
        $wrongYearClass = SchoolClass::query()->create(['name' => '1', 'academic_year_id' => $this->toYear->id, 'sort_order' => 1]);
        Student::query()->create(['name' => 'Mismatch', 'class_id' => $wrongYearClass->id, 'academic_year_id' => $this->fromYear->id]);
        Student::query()->create(['name' => 'No class', 'academic_year_id' => $this->fromYear->id]);

        $this->postJson('/api/promote', $this->payload())->assertUnprocessable()->assertJsonValidationErrors('class_id');

        $this->assertDatabaseCount('students', 2);
    }

    public function test_promotion_rejects_a_generated_student_id_that_belongs_to_another_year(): void
    {
        $this->authenticateWithStudentPermission();
        [$from] = $this->classesForBothYears(['1', '2']);
        $student = Student::query()->create(['name' => 'Clash', 'class_id' => $from['1']->id, 'academic_year_id' => $this->fromYear->id]);
        Student::query()->create(['name' => 'Squatter', 'student_id' => '2027-P'.str_pad((string) $student->id, 6, '0', STR_PAD_LEFT), 'academic_year_id' => $this->fromYear->id]);

        $this->postJson('/api/promote', $this->payload())->assertUnprocessable()->assertJsonValidationErrors('to_year_id');

        $this->assertDatabaseCount('students', 2);
    }

    /**
     * @return array{from_year_id: int, to_year_id: int}
     */
    private function payload(): array
    {
        return ['from_year_id' => $this->fromYear->id, 'to_year_id' => $this->toYear->id];
    }

    /**
     * @param  list<string>  $names
     * @return array{0: array<string, SchoolClass>, 1: array<string, SchoolClass>}
     */
    private function classesForBothYears(array $names): array
    {
        $from = [];
        $to = [];
        foreach ($names as $index => $name) {
            $from[$name] = SchoolClass::query()->create(['name' => $name, 'academic_year_id' => $this->fromYear->id, 'sort_order' => $index + 1]);
            $to[$name] = SchoolClass::query()->create(['name' => $name, 'academic_year_id' => $this->toYear->id, 'sort_order' => $index + 1]);
        }

        return [$from, $to];
    }

    private function authenticateWithStudentPermission(): User
    {
        $permission = Permission::query()->create(['name' => 'manage-students', 'guard_name' => 'web']);
        $role = Role::query()->create(['name' => 'student-manager', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        $user = User::factory()->create();
        $user->assignRole($role);

        Sanctum::actingAs($user, ['*']);

        return $user;
    }
}
