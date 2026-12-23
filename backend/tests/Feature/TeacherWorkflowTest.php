<?php

namespace Tests\Feature;

use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TeacherWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_endpoints_require_authentication_and_manage_teachers_permission(): void
    {
        $this->getJson('/api/teachers')->assertUnauthorized();

        Sanctum::actingAs(User::factory()->create(), ['*']);
        $this->getJson('/api/teachers')->assertForbidden();
        $this->postJson('/api/teachers', ['name' => 'No Access'])->assertForbidden();
        $this->deleteJson('/api/teachers/1')->assertForbidden();
        $this->assertDatabaseCount('teachers', 0);
    }

    public function test_teacher_can_be_created_viewed_and_updated(): void
    {
        $this->authenticateWithTeacherPermission();

        $created = $this->postJson('/api/teachers', [
            'name' => 'Abdul Kader',
            'email' => 'kader@example.com',
            'phone' => '01700000000',
            'designation' => 'Assistant Teacher',
            'salary' => 25000,
            'joining_date' => '2026-01-01',
        ])->assertCreated()->assertJsonPath('name', 'Abdul Kader');
        $id = $created->json('id');

        $this->getJson("/api/teachers/$id")->assertOk()->assertJsonPath('email', 'kader@example.com');
        $this->putJson("/api/teachers/$id", ['name' => 'Abdul Kader Sr.', 'salary' => 30000])->assertOk();
        $this->assertDatabaseHas('teachers', ['id' => $id, 'name' => 'Abdul Kader Sr.', 'salary' => 30000, 'email' => 'kader@example.com']);
    }

    public function test_teacher_input_is_validated(): void
    {
        $this->authenticateWithTeacherPermission();
        Teacher::query()->create(['name' => 'Existing', 'email' => 'taken@example.com']);
        $valid = ['name' => 'Valid Teacher'];

        $this->postJson('/api/teachers', [])->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->postJson('/api/teachers', [...$valid, 'email' => 'not-an-email'])->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->postJson('/api/teachers', [...$valid, 'email' => 'taken@example.com'])->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->postJson('/api/teachers', [...$valid, 'salary' => -1])->assertUnprocessable()->assertJsonValidationErrors('salary');
        $this->postJson('/api/teachers', [...$valid, 'salary' => 'lots'])->assertUnprocessable()->assertJsonValidationErrors('salary');
        $this->postJson('/api/teachers', [...$valid, 'joining_date' => 'someday'])->assertUnprocessable()->assertJsonValidationErrors('joining_date');
        $this->postJson('/api/teachers', [...$valid, 'status' => 'retired'])->assertUnprocessable()->assertJsonValidationErrors('status');
        $this->postJson('/api/teachers', [...$valid, 'phone' => str_repeat('1', 51)])->assertUnprocessable()->assertJsonValidationErrors('phone');
        $this->assertDatabaseCount('teachers', 1);

        $this->postJson('/api/teachers', [...$valid, 'email' => 'new@example.com', 'salary' => '25000.50', 'status' => 'inactive'])->assertCreated();
    }

    public function test_teacher_update_is_validated_but_allows_partial_changes(): void
    {
        $this->authenticateWithTeacherPermission();
        Teacher::query()->create(['name' => 'Other', 'email' => 'taken@example.com']);
        $teacher = Teacher::query()->create(['name' => 'Editable', 'email' => 'mine@example.com']);

        $this->putJson("/api/teachers/$teacher->id", ['designation' => 'Head Teacher'])->assertOk();
        $this->putJson("/api/teachers/$teacher->id", ['email' => 'mine@example.com', 'name' => 'Renamed'])->assertOk();
        $this->putJson("/api/teachers/$teacher->id", ['name' => ''])->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->putJson("/api/teachers/$teacher->id", ['email' => 'taken@example.com'])->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->putJson("/api/teachers/$teacher->id", ['salary' => -5])->assertUnprocessable()->assertJsonValidationErrors('salary');

        $this->assertDatabaseHas('teachers', ['id' => $teacher->id, 'name' => 'Renamed', 'designation' => 'Head Teacher', 'email' => 'mine@example.com']);
    }

    public function test_user_id_cannot_be_set_through_the_teacher_form(): void
    {
        $this->authenticateWithTeacherPermission();
        $other = User::factory()->create();

        $created = $this->postJson('/api/teachers', ['name' => 'Mass Assign', 'user_id' => $other->id])->assertCreated();

        $this->assertNull(Teacher::query()->findOrFail($created->json('id'))->user_id);
    }

    public function test_teachers_can_be_searched_filtered_sorted_and_paginated(): void
    {
        $this->authenticateWithTeacherPermission();
        Teacher::query()->create(['name' => 'Alpha Teacher', 'designation' => 'Head Teacher', 'email' => 'alpha@example.com']);
        Teacher::query()->create(['name' => 'Beta Teacher', 'designation' => 'Assistant Teacher', 'status' => 'inactive']);
        Teacher::query()->create(['name' => 'Gamma Teacher', 'designation' => 'Assistant Teacher']);

        $this->getJson('/api/teachers')->assertOk()->assertJsonCount(3, 'data')->assertJsonPath('soft_delete_ready', true);
        $this->getJson('/api/teachers?search=alpha@example')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Alpha Teacher');
        $this->getJson('/api/teachers?designation=Assistant Teacher')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/api/teachers?status=inactive')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Beta Teacher');
        $this->getJson('/api/teachers?sort_by=name&sort_direction=asc')->assertOk()->assertJsonPath('data.0.name', 'Alpha Teacher');
        $this->getJson('/api/teachers?per_page=2')->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('total', 3);
        $this->getJson('/api/teachers?with_filter_options=1')
            ->assertOk()
            ->assertJsonPath('filter_options.designations', ['Assistant Teacher', 'Head Teacher']);
    }

    public function test_teachers_can_be_trashed_listed_in_trash_and_restored(): void
    {
        $this->authenticateWithTeacherPermission();
        $one = Teacher::query()->create(['name' => 'Trash One']);
        $two = Teacher::query()->create(['name' => 'Trash Two']);
        $three = Teacher::query()->create(['name' => 'Trash Three']);

        $this->deleteJson("/api/teachers/$one->id")->assertOk();
        $this->postJson('/api/teachers/trash', ['ids' => [$two->id, $three->id]])->assertOk()->assertJsonPath('deleted', 2);
        $this->getJson('/api/teachers')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/teachers?trash=1')->assertOk()->assertJsonCount(3, 'data');
        $this->assertDatabaseHas('activity_logs', ['action' => 'deleted', 'subject_label' => 'Trash One']);

        $this->deleteJson("/api/teachers/$one->id")->assertNotFound();
        $this->postJson("/api/teachers/$one->id/restore")->assertOk()->assertJsonPath('restored', 1);
        $this->postJson('/api/teachers/restore', ['ids' => [$two->id, $three->id]])->assertOk()->assertJsonPath('restored', 2);
        $this->getJson('/api/teachers')->assertOk()->assertJsonCount(3, 'data');
        $this->getJson('/api/teachers?trash=1')->assertOk()->assertJsonCount(0, 'data');

        $this->postJson('/api/teachers/trash', ['ids' => []])->assertUnprocessable()->assertJsonValidationErrors('ids');
        $this->postJson('/api/teachers/restore', [])->assertUnprocessable()->assertJsonValidationErrors('ids');
    }

    public function test_teachers_can_be_exported_to_csv_with_filters(): void
    {
        $this->authenticateWithTeacherPermission();
        Teacher::query()->create(['name' => 'Export Me', 'designation' => 'Head Teacher', 'email' => 'export@example.com']);
        Teacher::query()->create(['name' => 'Skip Me', 'designation' => 'Assistant Teacher']);

        $csv = $this->get('/api/teachers/export?designation=Head Teacher')->assertOk()->streamedContent();

        $this->assertStringContainsString('name,email,phone,nid,designation', $csv);
        $this->assertStringContainsString('Export Me', $csv);
        $this->assertStringContainsString('export@example.com', $csv);
        $this->assertStringNotContainsString('Skip Me', $csv);
    }

    public function test_teachers_can_be_imported_from_csv(): void
    {
        $this->authenticateWithTeacherPermission();
        $csv = "name,email,designation,salary,status\r\n"
            ."Import One,one@example.com,Assistant Teacher,20000,\r\n"
            ."Import Two,,Head Teacher,35000,inactive\r\n";

        $this->postJson('/api/teachers/import', ['file' => UploadedFile::fake()->createWithContent('teachers.csv', $csv)])
            ->assertOk()->assertJsonPath('imported', 2);

        $this->assertDatabaseHas('teachers', ['name' => 'Import One', 'status' => 'active', 'salary' => 20000]);
        $this->assertDatabaseHas('teachers', ['name' => 'Import Two', 'status' => 'inactive']);
    }

    public function test_csv_import_is_all_or_nothing_and_rejects_bad_files(): void
    {
        $this->authenticateWithTeacherPermission();
        Teacher::query()->create(['name' => 'Existing', 'email' => 'taken@example.com']);

        $badRows = "name,email,salary\r\nGood Row,good@example.com,100\r\nTaken Email,taken@example.com,100\r\nBad Salary,bad@example.com,-5\r\nDup One,dup@example.com,1\r\nDup Two,DUP@example.com,1\r\n";
        $response = $this->postJson('/api/teachers/import', ['file' => UploadedFile::fake()->createWithContent('teachers.csv', $badRows)])
            ->assertUnprocessable();
        $this->assertSame([3, 4, 6], array_column($response->json('errors'), 'row'));
        $this->assertDatabaseMissing('teachers', ['name' => 'Good Row']);

        $this->postJson('/api/teachers/import', ['file' => UploadedFile::fake()->createWithContent('teachers.csv', "name,hacker\r\nX,1\r\n")])
            ->assertUnprocessable()->assertJsonPath('message', 'Unsupported CSV columns: hacker');
        $this->postJson('/api/teachers/import', ['file' => UploadedFile::fake()->createWithContent('teachers.csv', "email\r\nx@example.com\r\n")])
            ->assertUnprocessable()->assertJsonPath('message', 'CSV must contain a name column.');
        $this->postJson('/api/teachers/import', [])->assertUnprocessable()->assertJsonValidationErrors('file');
    }

    public function test_a_teacher_login_can_be_created_with_the_teacher_and_sees_own_routine(): void
    {
        $this->authenticateWithTeacherPermission();
        Role::query()->create(['name' => 'Teacher', 'guard_name' => 'web']);
        Permission::query()->create(['name' => 'view-routine', 'guard_name' => 'web']);
        Role::findByName('Teacher', 'web')->givePermissionTo('view-routine');

        $this->postJson('/api/teachers', ['name' => 'No Email', 'login_password' => 'a-long-private-password'])
            ->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->postJson('/api/teachers', ['name' => 'Short', 'email' => 'short@example.com', 'login_password' => 'short'])
            ->assertUnprocessable()->assertJsonValidationErrors('login_password');
        User::factory()->create(['email' => 'taken@example.com']);
        $this->postJson('/api/teachers', ['name' => 'Taken', 'email' => 'taken@example.com', 'login_password' => 'a-long-private-password'])
            ->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->assertDatabaseCount('teachers', 0);

        $created = $this->postJson('/api/teachers', ['name' => 'Abdul Kader', 'email' => 'kader@example.com', 'login_password' => 'a-long-private-password'])
            ->assertCreated();
        $user = User::query()->where('email', 'kader@example.com')->firstOrFail();
        $this->assertSame($user->id, $created->json('user_id'));
        $this->assertTrue($user->hasRole('Teacher'));
        $this->assertStringNotContainsString('a-long-private-password', json_encode($created->json()));
        $this->assertNull(Teacher::query()->find($created->json('id'))->getAttribute('login_password'));

        $this->postJson('/api/login', ['email' => 'kader@example.com', 'password' => 'a-long-private-password'])->assertOk();

        $this->putJson('/api/teachers/'.$created->json('id'), ['login_password' => 'another-long-password'])->assertOk();
        $this->assertSame(1, User::query()->where('email', 'kader@example.com')->count());
        $this->assertTrue(Hash::check('another-long-password', $user->fresh()->password));
    }

    public function test_a_teacher_without_a_login_password_gets_no_user(): void
    {
        $this->authenticateWithTeacherPermission();

        $created = $this->postJson('/api/teachers', ['name' => 'No Login', 'email' => 'nologin@example.com'])->assertCreated();

        $this->assertNull($created->json('user_id'));
        $this->assertDatabaseMissing('users', ['email' => 'nologin@example.com']);
    }

    private function authenticateWithTeacherPermission(): User
    {
        $permission = Permission::query()->create(['name' => 'manage-teachers', 'guard_name' => 'web']);
        $role = Role::query()->create(['name' => 'teacher-manager', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        $user = User::factory()->create();
        $user->assignRole($role);

        Sanctum::actingAs($user, ['*']);

        return $user;
    }
}
