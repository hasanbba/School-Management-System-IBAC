<?php

namespace Tests\Feature;

use App\Models\Exam;
use App\Models\Mark;
use App\Models\SchoolSetting;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class GradingScaleWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_grading_scale_endpoints_require_authentication_and_manage_academic_permission(): void
    {
        $this->getJson('/api/grading-scale')->assertUnauthorized();
        $this->putJson('/api/grading-scale', [])->assertUnauthorized();

        Sanctum::actingAs(User::factory()->create(), ['*']);
        $this->getJson('/api/grading-scale')->assertForbidden();
        $this->putJson('/api/grading-scale', ['scale' => $this->validScale()])->assertForbidden();
        $this->assertDatabaseCount('school_settings', 0);
    }

    public function test_default_scale_is_returned_until_a_custom_scale_is_saved(): void
    {
        $this->authenticateWithAcademicPermission();

        $response = $this->getJson('/api/grading-scale')->assertOk()->assertJsonCount(6, 'scale');

        $this->assertSame(['A+', 'A', 'B', 'C', 'D', 'F'], collect($response->json('scale'))->pluck('grade')->all());
        $this->assertEquals([80, 70, 60, 50, 40, 0], collect($response->json('scale'))->pluck('min_percent')->all());
        $this->assertEquals([5, 4, 3, 2, 1, 0], collect($response->json('scale'))->pluck('point')->all());
    }

    public function test_scale_is_saved_sorted_from_highest_threshold_and_returned_afterwards(): void
    {
        $this->authenticateWithAcademicPermission();

        $response = $this->putJson('/api/grading-scale', ['scale' => [
            ['min_percent' => 0, 'grade' => ' Fail ', 'point' => 0],
            ['min_percent' => 90, 'grade' => 'Excellent', 'point' => 4],
            ['min_percent' => 50.5, 'grade' => 'Good', 'point' => 2.5],
        ]])->assertOk();

        $this->assertSame(['Excellent', 'Good', 'Fail'], collect($response->json('scale'))->pluck('grade')->all());
        $this->assertEquals([90, 50.5, 0], collect($response->json('scale'))->pluck('min_percent')->all());
        $this->assertEquals(2.5, $response->json('scale.1.point'));
        $this->assertSame(['Excellent', 'Good', 'Fail'], collect($this->getJson('/api/grading-scale')->json('scale'))->pluck('grade')->all());
        $this->assertCount(3, SchoolSetting::query()->firstOrFail()->grading_scale);
    }

    public function test_saving_again_replaces_the_previous_scale_without_extra_settings_rows(): void
    {
        $this->authenticateWithAcademicPermission();

        $this->putJson('/api/grading-scale', ['scale' => $this->validScale()])->assertOk();
        $this->putJson('/api/grading-scale', ['scale' => [
            ['min_percent' => 50, 'grade' => 'Pass', 'point' => 1],
            ['min_percent' => 0, 'grade' => 'Fail', 'point' => 0],
        ]])->assertOk()->assertJsonCount(2, 'scale');

        $this->assertDatabaseCount('school_settings', 1);
        $this->getJson('/api/grading-scale')->assertOk()->assertJsonCount(2, 'scale');
    }

    public function test_scale_must_be_a_list_of_two_to_twenty_rows(): void
    {
        $this->authenticateWithAcademicPermission();

        $this->putJson('/api/grading-scale', [])->assertUnprocessable()->assertJsonValidationErrors('scale');
        $this->putJson('/api/grading-scale', ['scale' => 'A+'])->assertUnprocessable()->assertJsonValidationErrors('scale');
        $this->putJson('/api/grading-scale', ['scale' => [['min_percent' => 0, 'grade' => 'F', 'point' => 0]]])
            ->assertUnprocessable()->assertJsonValidationErrors('scale');
        $tooMany = collect(range(0, 20))->map(fn (int $number) => ['min_percent' => $number * 4, 'grade' => "G$number", 'point' => 1])->all();
        $this->putJson('/api/grading-scale', ['scale' => $tooMany])->assertUnprocessable()->assertJsonValidationErrors('scale');
    }

    public function test_each_row_is_validated(): void
    {
        $this->authenticateWithAcademicPermission();

        $this->putJson('/api/grading-scale', ['scale' => [[], []]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['scale.0.min_percent', 'scale.0.grade', 'scale.0.point']);
        $this->putJson('/api/grading-scale', ['scale' => [
            ['min_percent' => 101, 'grade' => 'A+', 'point' => 5],
            ['min_percent' => 0, 'grade' => 'F', 'point' => 0],
        ]])->assertUnprocessable()->assertJsonValidationErrors('scale.0.min_percent');
        $this->putJson('/api/grading-scale', ['scale' => [
            ['min_percent' => 50, 'grade' => 'P', 'point' => 11],
            ['min_percent' => 0, 'grade' => 'F', 'point' => -1],
        ]])->assertUnprocessable()->assertJsonValidationErrors(['scale.0.point', 'scale.1.point']);
        $this->putJson('/api/grading-scale', ['scale' => [
            ['min_percent' => 50, 'grade' => 'Far too long grade', 'point' => 1],
            ['min_percent' => 0, 'grade' => 'F', 'point' => 0],
        ]])->assertUnprocessable()->assertJsonValidationErrors('scale.0.grade');
        $this->assertDatabaseCount('school_settings', 0);
    }

    public function test_scale_must_cover_zero_percent_and_have_unique_thresholds_and_grades(): void
    {
        $this->authenticateWithAcademicPermission();

        $this->putJson('/api/grading-scale', ['scale' => [
            ['min_percent' => 80, 'grade' => 'A', 'point' => 4],
            ['min_percent' => 40, 'grade' => 'B', 'point' => 2],
        ]])->assertUnprocessable()->assertJsonValidationErrors('scale')
            ->assertJsonFragment(['Add a grade row with a 0% minimum to cover every score.']);

        $this->putJson('/api/grading-scale', ['scale' => [
            ['min_percent' => 40, 'grade' => 'A', 'point' => 4],
            ['min_percent' => 40, 'grade' => 'B', 'point' => 2],
            ['min_percent' => 0, 'grade' => 'F', 'point' => 0],
        ]])->assertUnprocessable()->assertJsonFragment(['Each minimum percentage must be unique.']);

        $this->putJson('/api/grading-scale', ['scale' => [
            ['min_percent' => 40, 'grade' => 'Pass', 'point' => 2],
            ['min_percent' => 20, 'grade' => 'pass ', 'point' => 1],
            ['min_percent' => 0, 'grade' => 'F', 'point' => 0],
        ]])->assertUnprocessable()->assertJsonFragment(['Each grade label must be unique.']);

        $this->assertDatabaseCount('school_settings', 0);
    }

    public function test_saved_scale_changes_the_grade_shown_on_result_cards(): void
    {
        $this->authenticateWithPermissions(['manage-academic', 'manage-exams']);
        $this->putJson('/api/grading-scale', ['scale' => [
            ['min_percent' => 90, 'grade' => 'Excellent', 'point' => 4],
            ['min_percent' => 0, 'grade' => 'Fail', 'point' => 0],
        ]])->assertOk();
        $exam = Exam::query()->create(['name' => 'Midterm']);
        $student = Student::query()->create(['name' => 'Scaled']);
        $subject = Subject::query()->create(['name' => 'Math']);
        Mark::query()->create(['exam_id' => $exam->id, 'student_id' => $student->id, 'subject_id' => $subject->id, 'subject_name' => 'Math', 'full_mark' => 100, 'obtained_mark' => 85]);

        $this->getJson("/api/results/student/$student->id/exam/$exam->id")
            ->assertOk()->assertJsonPath('grade', 'Fail')->assertJsonPath('status', 'Fail');
    }

    /**
     * @return list<array{min_percent: int, grade: string, point: int}>
     */
    private function validScale(): array
    {
        return [
            ['min_percent' => 80, 'grade' => 'A+', 'point' => 5],
            ['min_percent' => 40, 'grade' => 'D', 'point' => 1],
            ['min_percent' => 0, 'grade' => 'F', 'point' => 0],
        ];
    }

    private function authenticateWithAcademicPermission(): User
    {
        return $this->authenticateWithPermissions(['manage-academic']);
    }

    /**
     * @param  list<string>  $permissions
     */
    private function authenticateWithPermissions(array $permissions): User
    {
        $role = Role::query()->create(['name' => 'academic-manager', 'guard_name' => 'web']);
        foreach ($permissions as $name) {
            $role->givePermissionTo(Permission::query()->create(['name' => $name, 'guard_name' => 'web']));
        }
        $user = User::factory()->create();
        $user->assignRole($role);

        Sanctum::actingAs($user, ['*']);

        return $user;
    }
}
