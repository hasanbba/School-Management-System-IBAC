<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ActivityLogWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_activity_log_requires_authentication_and_the_admin_role(): void
    {
        $this->getJson('/api/activity-logs')->assertUnauthorized();

        $role = Role::query()->create(['name' => 'Accountant', 'guard_name' => 'web']);
        $role->givePermissionTo(Permission::query()->create(['name' => 'view-dashboard', 'guard_name' => 'web']));
        $user = User::factory()->create();
        $user->assignRole($role);
        Sanctum::actingAs($user, ['*']);

        $this->getJson('/api/activity-logs')->assertForbidden()->assertJsonPath('message', 'Only administrators can view the activity log.');
    }

    public function test_model_changes_are_logged_with_actor_and_request_details(): void
    {
        $admin = $this->actingAsAdmin('Admin User', 'admin@example.com');
        ActivityLog::query()->delete();

        $teacher = Teacher::query()->create(['name' => 'Logged Teacher', 'salary' => 100]);
        $teacher->update(['salary' => 200]);

        $created = ActivityLog::query()->where('action', 'created')->where('subject_type', 'Teacher')->firstOrFail();
        $this->assertSame($admin->id, $created->actor_id);
        $this->assertSame('Admin User', $created->actor_name);
        $this->assertSame('admin@example.com', $created->actor_email);
        $this->assertSame((string) $teacher->id, $created->subject_id);
        $this->assertSame('Logged Teacher', $created->subject_label);
        $this->assertSame('Logged Teacher', $created->changes['new']['name']);

        $updated = ActivityLog::query()->where('action', 'updated')->where('subject_type', 'Teacher')->firstOrFail();
        $this->assertEquals(100, $updated->changes['old']['salary']);
        $this->assertEquals(200, $updated->changes['new']['salary']);
        $this->assertArrayNotHasKey('updated_at', $updated->changes['new']);
        $this->assertArrayNotHasKey('name', $updated->changes['new']);
    }

    public function test_changes_made_through_the_api_are_attributed_to_the_signed_in_user(): void
    {
        $role = Role::query()->create(['name' => 'student-manager', 'guard_name' => 'web']);
        $role->givePermissionTo(Permission::query()->create(['name' => 'manage-students', 'guard_name' => 'web']));
        $user = User::factory()->create(['name' => 'Registrar']);
        $user->assignRole($role);
        Sanctum::actingAs($user, ['*']);
        $class = SchoolClass::query()->create(['name' => 'Class 1']);
        ActivityLog::query()->delete();

        $id = $this->postJson('/api/students', ['name' => 'Api Student', 'class_id' => $class->id])->assertCreated()->json('id');
        $this->deleteJson("/api/students/$id")->assertOk();

        $this->assertDatabaseHas('activity_logs', ['action' => 'created', 'subject_type' => 'Student', 'subject_label' => 'Api Student', 'actor_name' => 'Registrar']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'deleted', 'subject_type' => 'Student', 'subject_id' => (string) $id, 'actor_name' => 'Registrar']);
    }

    public function test_soft_deleting_and_restoring_are_logged_without_noise(): void
    {
        $this->actingAsAdmin();
        $student = Student::query()->create(['name' => 'Trash Cycle']);
        ActivityLog::query()->delete();

        $student->delete();
        $student->restore();

        $this->assertSame(['deleted', 'restored'], ActivityLog::query()->orderBy('id')->pluck('action')->all());
    }

    public function test_saving_without_changes_and_the_log_itself_are_not_logged(): void
    {
        $this->actingAsAdmin();
        $teacher = Teacher::query()->create(['name' => 'Same']);
        ActivityLog::query()->delete();

        $teacher->update(['name' => 'Same']);
        $teacher->touch();

        $this->assertDatabaseCount('activity_logs', 0);
        ActivityLogger::recordSnapshot('created', 'Manual', 1, 'Manual entry');
        $this->assertDatabaseCount('activity_logs', 1);
    }

    public function test_sensitive_values_are_never_stored(): void
    {
        $this->actingAsAdmin();
        ActivityLog::query()->delete();

        $user = User::factory()->create(['password' => 'secret-hash']);
        $user->update(['password' => 'new-secret-hash', 'name' => 'Renamed User']);

        $logs = ActivityLog::query()->where('subject_type', 'User')->get();
        $this->assertCount(2, $logs);
        $this->assertStringNotContainsString('secret-hash', json_encode($logs->pluck('changes')->all()));
        $this->assertStringNotContainsString('remember_token', json_encode($logs->pluck('changes')->all()));
        $updated = $logs->firstWhere('action', 'updated');
        $this->assertSame('Renamed User', $updated->changes['new']['name']);
        $this->assertArrayNotHasKey('password', $updated->changes['new']);
        $this->assertArrayNotHasKey('password', $updated->changes['old']);

        ActivityLogger::recordSnapshot('updated', 'Setting', 1, 'Keys', ['new' => ['api_key' => 'abc', 'client_secret' => 'def', 'visible' => 'yes']]);
        $manual = ActivityLog::query()->where('subject_type', 'Setting')->firstOrFail();
        $this->assertSame(['visible' => 'yes'], $manual->changes['new']);
    }

    public function test_changes_without_a_signed_in_user_are_attributed_to_the_system(): void
    {
        Teacher::query()->create(['name' => 'Seeded Teacher']);

        $this->assertDatabaseHas('activity_logs', ['subject_label' => 'Seeded Teacher', 'actor_name' => 'System', 'actor_id' => null, 'actor_email' => null]);
    }

    public function test_log_is_listed_newest_first_and_paginated(): void
    {
        $this->actingAsAdmin();
        ActivityLog::query()->delete();
        foreach (range(1, 30) as $number) {
            ActivityLogger::recordSnapshot('created', 'Item', $number, "Item $number");
        }

        $response = $this->getJson('/api/activity-logs')->assertOk()->assertJsonCount(25, 'data')->assertJsonPath('total', 30);
        $this->assertSame('Item 30', $response->json('data.0.subject_label'));
        $this->getJson('/api/activity-logs?page=2')->assertOk()->assertJsonCount(5, 'data');
        $this->getJson('/api/activity-logs?per_page=1')->assertOk()->assertJsonCount(10, 'data');
        $this->getJson('/api/activity-logs?per_page=500')->assertOk()->assertJsonCount(30, 'data');
    }

    public function test_log_can_be_filtered_by_action_and_searched(): void
    {
        $this->actingAsAdmin();
        ActivityLog::query()->delete();
        ActivityLogger::recordSnapshot('created', 'Student', 7, 'Rakib Hasan');
        ActivityLogger::recordSnapshot('updated', 'Teacher', 8, 'Fatema Begum');
        ActivityLogger::recordSnapshot('deleted', 'Notice', 9, 'Holiday notice');

        $this->getJson('/api/activity-logs?action=updated')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.subject_label', 'Fatema Begum');
        $this->getJson('/api/activity-logs?action=bogus')->assertOk()->assertJsonCount(3, 'data');
        $this->getJson('/api/activity-logs?search=Rakib')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/activity-logs?search=Teacher')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/activity-logs?search=9')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.subject_type', 'Notice');
        $this->getJson('/api/activity-logs?search=Test Admin')->assertOk()->assertJsonCount(3, 'data');
        $this->getJson('/api/activity-logs?search=test-admin@example.com')->assertOk()->assertJsonCount(3, 'data');
        $this->getJson('/api/activity-logs?search=Nobody')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/activity-logs?action=deleted&search=Holiday')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/activity-logs?action=created&search=Holiday')->assertOk()->assertJsonCount(0, 'data');
    }

    private function actingAsAdmin(string $name = 'Test Admin', string $email = 'test-admin@example.com'): User
    {
        $role = Role::query()->firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        $admin = User::factory()->create(['name' => $name, 'email' => $email]);
        $admin->assignRole($role);
        Sanctum::actingAs($admin, ['*']);

        return $admin;
    }
}
