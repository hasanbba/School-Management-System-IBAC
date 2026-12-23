<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DisabledLoginWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function login(string $email): TestResponse
    {
        $this->flushHeaders();
        $this->app['auth']->forgetGuards();

        return $this->postJson('/api/login', ['email' => $email, 'password' => 'a-long-private-password']);
    }

    private function user(string $email, string $role): User
    {
        Role::findOrCreate($role, 'web');
        $user = User::factory()->create(['email' => $email, 'password' => Hash::make('a-long-private-password')]);
        $user->assignRole($role);

        return $user;
    }

    public function test_inactive_teacher_cannot_log_in_and_existing_tokens_stop_working(): void
    {
        $user = $this->user('kader@example.com', 'Teacher');
        $teacher = Teacher::query()->create(['name' => 'Kader', 'email' => 'kader@example.com', 'user_id' => $user->id, 'status' => 'active']);

        $token = $this->login('kader@example.com')->assertOk()->json('token');
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/teacher-portal/me')->assertOk();

        $teacher->update(['status' => 'inactive']);

        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/teacher-portal/me')->assertForbidden();
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->login('kader@example.com')->assertForbidden()->assertJsonPath('message', 'This account has been disabled. Please contact the school office.');

        $teacher->update(['status' => 'active']);
        $this->login('kader@example.com')->assertOk();
    }

    public function test_removed_teacher_and_email_matched_teacher_are_disabled_too(): void
    {
        $this->user('gone@example.com', 'Teacher');
        Teacher::query()->create(['name' => 'Gone', 'email' => 'GONE@example.com', 'status' => 'active'])->forceFill(['deleted_at' => now()])->save();

        $this->login('gone@example.com')->assertForbidden();
    }

    public function test_guardian_is_disabled_only_when_every_linked_student_is_inactive_or_removed(): void
    {
        $user = $this->user('parent@example.com', 'Guardian');
        $old = Student::query()->create(['name' => 'Old', 'user_id' => $user->id, 'status' => 'inactive']);
        $new = Student::query()->create(['name' => 'New', 'user_id' => $user->id, 'status' => 'active']);

        $this->login('parent@example.com')->assertOk();

        $new->update(['status' => 'inactive']);
        $this->login('parent@example.com')->assertForbidden();

        $new->update(['status' => 'active']);
        $old->delete();
        $this->login('parent@example.com')->assertOk();

        $new->delete();
        $this->login('parent@example.com')->assertForbidden();
    }

    public function test_admins_and_unlinked_users_are_never_disabled(): void
    {
        $admin = $this->user('admin@example.com', 'Admin');
        Teacher::query()->create(['name' => 'Admin Teacher', 'user_id' => $admin->id, 'status' => 'inactive']);
        $this->user('plain@example.com', 'Accountant');

        $this->login('admin@example.com')->assertOk();
        $this->login('plain@example.com')->assertOk();
    }
}
