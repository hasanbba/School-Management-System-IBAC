<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\ActivityLog;
use App\Models\FeeStructure;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SchoolSetupWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_setup_endpoints_require_authentication_and_manage_academic_permission(): void
    {
        foreach (['academic-years', 'classes', 'sections', 'subjects'] as $resource) {
            $this->getJson("/api/$resource")->assertUnauthorized();
        }

        Sanctum::actingAs(User::factory()->create(), ['*']);
        foreach (['academic-years', 'classes', 'sections', 'subjects'] as $resource) {
            $this->getJson("/api/$resource")->assertForbidden();
            $this->postJson("/api/$resource", ['name' => 'Blocked'])->assertForbidden();
            $this->deleteJson("/api/$resource/1")->assertForbidden();
        }
        $this->assertDatabaseCount('academic_years', 0);
        $this->assertDatabaseCount('school_classes', 0);
    }

    public function test_academic_year_can_be_created_updated_and_deleted(): void
    {
        $this->authenticateWithAcademicPermission();

        $id = $this->postJson('/api/academic-years', ['name' => '2027', 'start_date' => '2027-01-01', 'end_date' => '2027-12-31', 'is_current' => true])
            ->assertCreated()->assertJsonPath('name', '2027')->json('id');

        $this->putJson("/api/academic-years/$id", ['name' => '2027-28', 'is_current' => false])->assertOk();
        $this->assertDatabaseHas('academic_years', ['id' => $id, 'name' => '2027-28', 'is_current' => false, 'start_date' => '2027-01-01']);
        $this->getJson('/api/academic-years')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson("/api/academic-years/$id")->assertOk()->assertJsonPath('name', '2027-28');

        $this->deleteJson("/api/academic-years/$id")->assertOk();
        $this->assertDatabaseMissing('academic_years', ['id' => $id]);
        $this->deleteJson("/api/academic-years/$id")->assertNotFound();
    }

    public function test_academic_year_input_is_validated(): void
    {
        $this->authenticateWithAcademicPermission();
        AcademicYear::query()->create(['name' => '2026', 'start_date' => '2026-01-01', 'end_date' => '2026-12-31']);

        $this->postJson('/api/academic-years', [])->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->postJson('/api/academic-years', ['name' => '2026'])->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->postJson('/api/academic-years', ['name' => str_repeat('a', 256)])->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->postJson('/api/academic-years', ['name' => '2027', 'start_date' => 'someday'])->assertUnprocessable()->assertJsonValidationErrors('start_date');
        $this->postJson('/api/academic-years', ['name' => '2027', 'start_date' => '2027-06-01', 'end_date' => '2027-01-01'])
            ->assertUnprocessable()->assertJsonValidationErrors('end_date');
        $this->postJson('/api/academic-years', ['name' => '2027', 'is_current' => 'maybe'])->assertUnprocessable()->assertJsonValidationErrors('is_current');
        $this->assertDatabaseCount('academic_years', 1);

        $this->postJson('/api/academic-years', ['name' => '2027', 'start_date' => '2027-01-01', 'end_date' => '2027-12-31'])->assertCreated();
    }

    public function test_academic_year_update_is_validated_but_allows_partial_changes(): void
    {
        $this->authenticateWithAcademicPermission();
        AcademicYear::query()->create(['name' => '2025']);
        $year = AcademicYear::query()->create(['name' => '2026', 'start_date' => '2026-06-01']);

        $this->putJson("/api/academic-years/$year->id", ['is_current' => true])->assertOk();
        $this->putJson("/api/academic-years/$year->id", ['name' => '2026', 'start_date' => '2026-06-01'])->assertOk();
        $this->putJson("/api/academic-years/$year->id", ['name' => ''])->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->putJson("/api/academic-years/$year->id", ['name' => '2025'])->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->putJson("/api/academic-years/$year->id", ['end_date' => '2026-01-01'])->assertUnprocessable()->assertJsonValidationErrors('end_date');

        $this->assertDatabaseHas('academic_years', ['id' => $year->id, 'name' => '2026', 'is_current' => true]);
    }

    public function test_class_input_is_validated_and_names_are_unique_within_an_academic_year(): void
    {
        $this->authenticateWithAcademicPermission();
        $year = AcademicYear::query()->create(['name' => '2026']);
        $otherYear = AcademicYear::query()->create(['name' => '2027']);
        SchoolClass::query()->create(['name' => 'Class 1', 'academic_year_id' => $year->id]);
        SchoolClass::query()->create(['name' => 'Unassigned']);

        $this->postJson('/api/classes', [])->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->postJson('/api/classes', ['name' => 'Class 2', 'academic_year_id' => 9999])->assertUnprocessable()->assertJsonValidationErrors('academic_year_id');
        $this->postJson('/api/classes', ['name' => 'Class 2', 'sort_order' => -1])->assertUnprocessable()->assertJsonValidationErrors('sort_order');
        $this->postJson('/api/classes', ['name' => 'Class 2', 'sort_order' => 'first'])->assertUnprocessable()->assertJsonValidationErrors('sort_order');
        $this->postJson('/api/classes', ['name' => 'Class 1', 'academic_year_id' => $year->id])->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->postJson('/api/classes', ['name' => 'Unassigned'])->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->assertDatabaseCount('school_classes', 2);

        $this->postJson('/api/classes', ['name' => 'Class 1', 'academic_year_id' => $otherYear->id, 'sort_order' => 1])->assertCreated();
    }

    public function test_class_update_is_validated_but_allows_partial_changes(): void
    {
        $this->authenticateWithAcademicPermission();
        $year = AcademicYear::query()->create(['name' => '2026']);
        SchoolClass::query()->create(['name' => 'Class 2', 'academic_year_id' => $year->id]);
        $class = SchoolClass::query()->create(['name' => 'Class 1', 'academic_year_id' => $year->id]);

        $this->putJson("/api/classes/$class->id", ['sort_order' => 3])->assertOk();
        $this->putJson("/api/classes/$class->id", ['name' => 'Class 1', 'sort_order' => 4])->assertOk();
        $this->putJson("/api/classes/$class->id", ['name' => ''])->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->putJson("/api/classes/$class->id", ['name' => 'Class 2'])->assertUnprocessable()->assertJsonValidationErrors('name');
        $otherYear = AcademicYear::query()->create(['name' => '2027']);
        SchoolClass::query()->create(['name' => 'Class 1', 'academic_year_id' => $otherYear->id]);
        $this->putJson("/api/classes/$class->id", ['academic_year_id' => $otherYear->id])->assertUnprocessable()->assertJsonValidationErrors('name');

        $this->assertDatabaseHas('school_classes', ['id' => $class->id, 'name' => 'Class 1', 'sort_order' => 4, 'academic_year_id' => $year->id]);
    }

    public function test_section_input_is_validated_and_names_are_unique_within_a_class(): void
    {
        $this->authenticateWithAcademicPermission();
        $class = SchoolClass::query()->create(['name' => 'Class 1']);
        $otherClass = SchoolClass::query()->create(['name' => 'Class 2']);
        Section::query()->create(['class_id' => $class->id, 'name' => 'A']);

        $this->postJson('/api/sections', [])->assertUnprocessable()->assertJsonValidationErrors(['class_id', 'name']);
        $this->postJson('/api/sections', ['class_id' => 9999, 'name' => 'B'])->assertUnprocessable()->assertJsonValidationErrors('class_id');
        $this->postJson('/api/sections', ['class_id' => $class->id, 'name' => 'A'])->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->postJson('/api/sections', ['class_id' => $class->id, 'name' => str_repeat('a', 256)])->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->assertDatabaseCount('sections', 1);

        $this->postJson('/api/sections', ['class_id' => $otherClass->id, 'name' => 'A'])->assertCreated();
    }

    public function test_section_update_is_validated_but_allows_partial_changes(): void
    {
        $this->authenticateWithAcademicPermission();
        $class = SchoolClass::query()->create(['name' => 'Class 1']);
        $otherClass = SchoolClass::query()->create(['name' => 'Class 2']);
        Section::query()->create(['class_id' => $class->id, 'name' => 'B']);
        Section::query()->create(['class_id' => $otherClass->id, 'name' => 'A']);
        $section = Section::query()->create(['class_id' => $class->id, 'name' => 'A']);

        $this->putJson("/api/sections/$section->id", ['name' => 'A'])->assertOk();
        $this->putJson("/api/sections/$section->id", ['name' => 'B'])->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->putJson("/api/sections/$section->id", ['name' => ''])->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->putJson("/api/sections/$section->id", ['class_id' => 9999])->assertUnprocessable()->assertJsonValidationErrors('class_id');
        $this->putJson("/api/sections/$section->id", ['class_id' => $otherClass->id])->assertUnprocessable()->assertJsonValidationErrors('name');

        $this->assertDatabaseHas('sections', ['id' => $section->id, 'class_id' => $class->id, 'name' => 'A']);
    }

    public function test_only_one_academic_year_can_be_current(): void
    {
        $this->authenticateWithAcademicPermission();
        $first = AcademicYear::query()->create(['name' => '2026', 'is_current' => true]);

        $second = $this->postJson('/api/academic-years', ['name' => '2027', 'is_current' => true])->assertCreated()->json('id');

        $this->assertFalse($first->fresh()->is_current);
        $this->assertTrue(AcademicYear::query()->findOrFail($second)->is_current);

        $this->putJson("/api/academic-years/$first->id", ['is_current' => true])->assertOk();
        $this->assertTrue($first->fresh()->is_current);
        $this->assertFalse(AcademicYear::query()->findOrFail($second)->is_current);
        $this->assertSame(1, AcademicYear::query()->where('is_current', true)->count());
    }

    public function test_adding_or_editing_a_non_current_year_leaves_the_current_year_alone(): void
    {
        $this->authenticateWithAcademicPermission();
        $current = AcademicYear::query()->create(['name' => '2026', 'is_current' => true]);

        $other = $this->postJson('/api/academic-years', ['name' => '2027', 'is_current' => false])->assertCreated()->json('id');
        $this->putJson("/api/academic-years/$other", ['name' => '2027-28'])->assertOk();
        $this->postJson('/api/academic-years', ['name' => '2028'])->assertCreated();

        $this->assertTrue($current->fresh()->is_current);
        $this->assertSame(1, AcademicYear::query()->where('is_current', true)->count());
    }

    public function test_clearing_the_current_flag_does_not_promote_another_year(): void
    {
        $this->authenticateWithAcademicPermission();
        $current = AcademicYear::query()->create(['name' => '2026', 'is_current' => true]);
        AcademicYear::query()->create(['name' => '2027']);

        $this->putJson("/api/academic-years/$current->id", ['is_current' => false])->assertOk();

        $this->assertSame(0, AcademicYear::query()->where('is_current', true)->count());
    }

    public function test_switching_the_current_year_is_recorded_in_the_activity_log(): void
    {
        $this->authenticateWithAcademicPermission();
        $first = AcademicYear::query()->create(['name' => '2026', 'is_current' => true]);
        $second = AcademicYear::query()->create(['name' => '2027']);
        ActivityLog::query()->delete();

        $this->putJson("/api/academic-years/$second->id", ['is_current' => true])->assertOk();

        $this->assertDatabaseHas('activity_logs', ['action' => 'updated', 'subject_type' => 'AcademicYear', 'subject_id' => (string) $first->id]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'updated', 'subject_type' => 'AcademicYear', 'subject_id' => (string) $second->id]);
    }

    public function test_migration_cleans_up_years_that_were_all_marked_current(): void
    {
        foreach (['2025', '2026', '2027'] as $name) {
            DB::table('academic_years')->insert(['name' => $name, 'is_current' => true, 'created_at' => now(), 'updated_at' => now()]);
        }
        DB::table('academic_years')->insert(['name' => '2028', 'is_current' => false, 'created_at' => now(), 'updated_at' => now()]);

        (require database_path('migrations/2026_12_24_000000_keep_one_current_academic_year.php'))->up();

        $this->assertSame(['2027'], DB::table('academic_years')->where('is_current', true)->pluck('name')->all());
        $this->assertDatabaseCount('academic_years', 4);
    }

    public function test_deleting_an_academic_year_keeps_its_classes_unlinked(): void
    {
        $this->authenticateWithAcademicPermission();
        $year = AcademicYear::query()->create(['name' => '2026']);
        $class = SchoolClass::query()->create(['name' => 'Class 1', 'academic_year_id' => $year->id]);

        $this->deleteJson("/api/academic-years/$year->id")->assertOk();

        $this->assertNull($class->fresh()->academic_year_id);
    }

    public function test_class_can_be_created_updated_filtered_and_deleted(): void
    {
        $this->authenticateWithAcademicPermission();
        $year = AcademicYear::query()->create(['name' => '2026']);
        $otherYear = AcademicYear::query()->create(['name' => '2027']);

        $id = $this->postJson('/api/classes', ['name' => 'Class 1', 'sort_order' => 1, 'academic_year_id' => $year->id])
            ->assertCreated()->assertJsonPath('name', 'Class 1')->json('id');
        $this->postJson('/api/classes', ['name' => 'Class 1', 'sort_order' => 1, 'academic_year_id' => $otherYear->id])->assertCreated();

        $this->putJson("/api/classes/$id", ['name' => 'Class One', 'sort_order' => 5])->assertOk();
        $this->assertDatabaseHas('school_classes', ['id' => $id, 'name' => 'Class One', 'sort_order' => 5, 'academic_year_id' => $year->id]);
        $this->getJson('/api/classes')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson("/api/classes?academic_year_id=$year->id")->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Class One');
        $this->getJson('/api/classes?search=One')->assertOk()->assertJsonCount(1, 'data');

        $this->deleteJson("/api/classes/$id")->assertOk();
        $this->assertDatabaseMissing('school_classes', ['id' => $id]);
    }

    public function test_deleting_a_class_removes_its_sections_and_subject_links_but_not_subjects(): void
    {
        $this->authenticateWithAcademicPermission();
        $class = SchoolClass::query()->create(['name' => 'Class 1']);
        Section::query()->create(['class_id' => $class->id, 'name' => 'A']);
        $subject = Subject::query()->create(['name' => 'Bangla']);
        $subject->classes()->attach($class->id);

        $this->deleteJson("/api/classes/$class->id")->assertOk();

        $this->assertDatabaseCount('sections', 0);
        $this->assertDatabaseCount('class_subject', 0);
        $this->assertDatabaseHas('subjects', ['id' => $subject->id]);
    }

    public function test_sections_belong_to_a_class_and_can_be_filtered_by_it(): void
    {
        $this->authenticateWithAcademicPermission();
        $first = SchoolClass::query()->create(['name' => 'Class 1']);
        $second = SchoolClass::query()->create(['name' => 'Class 2']);

        $id = $this->postJson('/api/sections', ['class_id' => $first->id, 'name' => 'A'])->assertCreated()->json('id');
        $this->postJson('/api/sections', ['class_id' => $second->id, 'name' => 'A'])->assertCreated();
        $this->postJson('/api/sections', ['class_id' => $first->id, 'name' => 'B'])->assertCreated();

        $this->getJson('/api/sections')->assertOk()->assertJsonCount(3, 'data')->assertJsonStructure(['data' => [['school_class' => ['name']]]]);
        $this->getJson("/api/sections?class_id=$first->id")->assertOk()->assertJsonCount(2, 'data');
        $this->putJson("/api/sections/$id", ['name' => 'Alpha'])->assertOk();
        $this->assertDatabaseHas('sections', ['id' => $id, 'name' => 'Alpha', 'class_id' => $first->id]);
        $this->deleteJson("/api/sections/$id")->assertOk();
        $this->assertDatabaseCount('sections', 2);
    }

    public function test_subject_is_created_with_the_classes_it_is_taught_in(): void
    {
        $this->authenticateWithAcademicPermission();
        $first = SchoolClass::query()->create(['name' => 'Class 1']);
        $second = SchoolClass::query()->create(['name' => 'Class 2']);

        $response = $this->postJson('/api/subjects', ['name' => 'Bangla', 'code' => 'BAN', 'class_ids' => [$first->id, $second->id]])
            ->assertCreated()->assertJsonPath('name', 'Bangla')->assertJsonCount(2, 'classes');

        $this->assertEqualsCanonicalizing([$first->id, $second->id], collect($response->json('classes'))->pluck('id')->all());
        $this->assertDatabaseCount('class_subject', 2);
    }

    public function test_subject_validation_requires_name_and_valid_distinct_classes(): void
    {
        $this->authenticateWithAcademicPermission();
        $class = SchoolClass::query()->create(['name' => 'Class 1']);

        $this->postJson('/api/subjects', [])->assertUnprocessable()->assertJsonValidationErrors(['name', 'class_ids']);
        $this->postJson('/api/subjects', ['name' => 'Math', 'class_ids' => []])->assertUnprocessable()->assertJsonValidationErrors('class_ids');
        $this->postJson('/api/subjects', ['name' => 'Math', 'class_ids' => [9999]])->assertUnprocessable()->assertJsonValidationErrors('class_ids.0');
        $this->postJson('/api/subjects', ['name' => 'Math', 'class_ids' => [$class->id, $class->id]])->assertUnprocessable()->assertJsonValidationErrors('class_ids.0');
        $this->postJson('/api/subjects', ['name' => 'Math', 'class_ids' => [$class->id], 'academic_year_id' => 9999])->assertUnprocessable()->assertJsonValidationErrors('academic_year_id');
        $this->postJson('/api/subjects', ['name' => str_repeat('a', 256), 'class_ids' => [$class->id]])->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->assertDatabaseCount('subjects', 0);
    }

    public function test_subject_classes_can_be_changed_or_left_alone_on_update(): void
    {
        $this->authenticateWithAcademicPermission();
        $first = SchoolClass::query()->create(['name' => 'Class 1']);
        $second = SchoolClass::query()->create(['name' => 'Class 2']);
        $id = $this->postJson('/api/subjects', ['name' => 'Math', 'class_ids' => [$first->id]])->assertCreated()->json('id');

        $this->putJson("/api/subjects/$id", ['name' => 'Mathematics'])->assertOk()->assertJsonCount(1, 'classes');
        $this->putJson("/api/subjects/$id", ['name' => 'Mathematics', 'class_ids' => [$second->id]])
            ->assertOk()->assertJsonPath('classes.0.id', $second->id)->assertJsonCount(1, 'classes');
        $this->putJson("/api/subjects/$id", ['name' => 'Mathematics', 'class_ids' => []])->assertUnprocessable()->assertJsonValidationErrors('class_ids');
        $this->putJson("/api/subjects/$id", ['name' => ''])->assertUnprocessable()->assertJsonValidationErrors('name');

        $this->assertDatabaseHas('subjects', ['id' => $id, 'name' => 'Mathematics']);
        $this->assertDatabaseHas('class_subject', ['subject_id' => $id, 'class_id' => $second->id]);
        $this->assertDatabaseMissing('class_subject', ['subject_id' => $id, 'class_id' => $first->id]);
    }

    public function test_subjects_can_be_filtered_by_class_and_deleted_with_their_links(): void
    {
        $this->authenticateWithAcademicPermission();
        $first = SchoolClass::query()->create(['name' => 'Class 1']);
        $second = SchoolClass::query()->create(['name' => 'Class 2']);
        $bangla = $this->postJson('/api/subjects', ['name' => 'Bangla', 'class_ids' => [$first->id, $second->id]])->json('id');
        $this->postJson('/api/subjects', ['name' => 'Drawing', 'class_ids' => [$second->id]])->assertCreated();

        $this->getJson('/api/subjects')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson("/api/subjects?class_id=$first->id")->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Bangla');
        $this->getJson("/api/subjects?class_id=$second->id")->assertOk()->assertJsonCount(2, 'data');

        $this->deleteJson("/api/subjects/$bangla")->assertOk();
        $this->assertDatabaseMissing('subjects', ['id' => $bangla]);
        $this->assertDatabaseCount('class_subject', 1);
    }

    public function test_sections_can_be_switched_off_for_the_whole_school(): void
    {
        $role = Role::query()->create(['name' => 'setup-manager', 'guard_name' => 'web']);
        $role->givePermissionTo(Permission::query()->create(['name' => 'manage-academic', 'guard_name' => 'web']));
        $role->givePermissionTo(Permission::query()->create(['name' => 'manage-notices', 'guard_name' => 'web']));
        $role->givePermissionTo(Permission::query()->create(['name' => 'manage-students', 'guard_name' => 'web']));
        $user = User::factory()->create();
        $user->assignRole($role);
        Sanctum::actingAs($user, ['*']);
        $class = SchoolClass::query()->create(['name' => 'Class 1']);
        Section::query()->create(['class_id' => $class->id, 'name' => 'A']);

        $this->getJson('/api/students/filter-options')->assertOk()->assertJsonPath('section_enabled', true)->assertJsonCount(1, 'sections');

        $this->putJson('/api/cms/setting', ['section_enabled' => false])->assertOk()->assertJsonPath('section_enabled', false);

        $this->getJson('/api/students/filter-options')->assertOk()->assertJsonPath('section_enabled', false)->assertJsonCount(0, 'sections');
        $this->putJson('/api/cms/setting', ['section_enabled' => true])->assertOk();
        $this->getJson('/api/students/filter-options')->assertOk()->assertJsonPath('section_enabled', true)->assertJsonCount(1, 'sections');
    }

    public function test_year_rollover_copies_the_class_setup_but_not_students_or_history(): void
    {
        $this->authenticateWithAcademicPermission();
        $old = AcademicYear::query()->create(['name' => '2026', 'start_date' => '2026-01-01', 'end_date' => '2026-12-31', 'is_current' => true]);
        $one = SchoolClass::query()->create(['name' => 'Class 1', 'sort_order' => 1, 'academic_year_id' => $old->id]);
        $two = SchoolClass::query()->create(['name' => 'Class 2', 'sort_order' => 2, 'academic_year_id' => $old->id]);
        $one->sections()->create(['name' => 'A']);
        $one->sections()->create(['name' => 'B']);
        $subject = Subject::query()->create(['name' => 'Bangla']);
        $one->subjects()->attach($subject->id);
        $structure = FeeStructure::query()->create(['academic_year_id' => $old->id, 'class_id' => $one->id, 'monthly_tuition' => 500, 'admission_fee' => 1000]);
        $structure->monthlyOverrides()->create(['month' => 3, 'monthly_tuition' => 450]);
        $student = Student::query()->create(['name' => 'Kid', 'class_id' => $one->id, 'academic_year_id' => $old->id]);

        $response = $this->postJson('/api/academic-years/rollover', [
            'from_year_id' => $old->id, 'name' => '2027', 'start_date' => '2027-01-01', 'end_date' => '2027-12-31',
        ])->assertCreated()->assertJsonPath('copied', ['classes' => 2, 'sections' => 2, 'fee_structures' => 1]);

        $new = AcademicYear::query()->findOrFail($response->json('year.id'));
        $this->assertFalse($new->is_current);
        $this->assertTrue($old->fresh()->is_current);
        $newOne = SchoolClass::query()->where('academic_year_id', $new->id)->where('name', 'Class 1')->firstOrFail();
        $this->assertNotSame($one->id, $newOne->id);
        $this->assertSame(1, $newOne->sort_order);
        $this->assertEqualsCanonicalizing(['A', 'B'], $newOne->sections()->pluck('name')->all());
        $this->assertSame([$subject->id], $newOne->subjects()->pluck('subjects.id')->all());
        $newFee = FeeStructure::query()->where('academic_year_id', $new->id)->firstOrFail();
        $this->assertSame($newOne->id, $newFee->class_id);
        $this->assertEquals(500, $newFee->monthly_tuition);
        $this->assertEquals(450, $newFee->monthlyOverrides()->firstOrFail()->monthly_tuition);
        $this->assertSame(2, SchoolClass::query()->where('academic_year_id', $old->id)->count());
        $this->assertSame($old->id, $student->fresh()->academic_year_id);
        $this->assertSame($one->id, $student->fresh()->class_id);
    }

    public function test_year_rollover_can_skip_fees_and_make_the_new_year_current(): void
    {
        $this->authenticateWithAcademicPermission();
        $old = AcademicYear::query()->create(['name' => '2026', 'is_current' => true]);
        $class = SchoolClass::query()->create(['name' => 'Class 1', 'academic_year_id' => $old->id]);
        FeeStructure::query()->create(['academic_year_id' => $old->id, 'class_id' => $class->id, 'monthly_tuition' => 500]);

        $response = $this->postJson('/api/academic-years/rollover', [
            'from_year_id' => $old->id, 'name' => '2027', 'start_date' => '2027-01-01', 'end_date' => '2027-12-31',
            'make_current' => true, 'copy_fees' => false,
        ])->assertCreated()->assertJsonPath('copied.fee_structures', 0);

        $this->assertTrue(AcademicYear::query()->findOrFail($response->json('year.id'))->is_current);
        $this->assertFalse($old->fresh()->is_current);
        $this->assertSame(1, AcademicYear::query()->where('is_current', true)->count());
        $this->assertSame(1, FeeStructure::query()->count());
    }

    public function test_year_rollover_is_validated_and_permission_protected(): void
    {
        $old = AcademicYear::query()->create(['name' => '2026']);
        $payload = ['from_year_id' => $old->id, 'name' => '2027', 'start_date' => '2027-01-01', 'end_date' => '2027-12-31'];
        $this->postJson('/api/academic-years/rollover', $payload)->assertUnauthorized();
        Sanctum::actingAs(User::factory()->create(), ['*']);
        $this->postJson('/api/academic-years/rollover', $payload)->assertForbidden();

        $this->authenticateWithAcademicPermission();
        $this->postJson('/api/academic-years/rollover', array_merge($payload, ['name' => '2026']))->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->postJson('/api/academic-years/rollover', array_merge($payload, ['end_date' => '2026-12-31']))->assertUnprocessable()->assertJsonValidationErrors('end_date');
        $this->postJson('/api/academic-years/rollover', array_merge($payload, ['from_year_id' => 9999]))->assertUnprocessable()->assertJsonValidationErrors('from_year_id');
        $this->assertSame(1, AcademicYear::query()->count());
    }

    private function authenticateWithAcademicPermission(): User
    {
        $permission = Permission::query()->create(['name' => 'manage-academic', 'guard_name' => 'web']);
        $role = Role::query()->create(['name' => 'academic-manager', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        $user = User::factory()->create();
        $user->assignRole($role);

        Sanctum::actingAs($user, ['*']);

        return $user;
    }
}
