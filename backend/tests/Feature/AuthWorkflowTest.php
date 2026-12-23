<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AuthWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_log_in_and_receives_token_roles_and_permissions(): void
    {
        $user = $this->userWithPermission('teacher@example.com', 'secret-password', 'Teacher', 'view-dashboard');

        $response = $this->postJson('/api/login', ['email' => 'teacher@example.com', 'password' => 'secret-password'])
            ->assertOk()
            ->assertJsonPath('user.email', 'teacher@example.com')
            ->assertJsonPath('roles', ['Teacher'])
            ->assertJsonPath('permissions', ['view-dashboard']);

        $this->assertNotEmpty($response->json('token'));
        $this->assertArrayNotHasKey('password', $response->json('user'));
        $this->assertDatabaseHas('personal_access_tokens', ['tokenable_id' => $user->id]);
    }

    public function test_login_rejects_wrong_password_unknown_email_and_invalid_input(): void
    {
        $this->userWithPermission('teacher@example.com', 'secret-password', 'Teacher', 'view-dashboard');

        $this->postJson('/api/login', ['email' => 'teacher@example.com', 'password' => 'wrong'])
            ->assertUnauthorized()->assertJsonPath('message', 'Invalid credentials');
        $this->postJson('/api/login', ['email' => 'nobody@example.com', 'password' => 'secret-password'])
            ->assertUnauthorized()->assertJsonPath('message', 'Invalid credentials');
        $this->postJson('/api/login', ['email' => 'not-an-email', 'password' => ''])
            ->assertUnprocessable()->assertJsonValidationErrors(['email', 'password']);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_login_is_rate_limited_after_five_attempts(): void
    {
        $payload = ['email' => 'teacher@example.com', 'password' => 'wrong'];

        foreach (range(1, 5) as $attempt) {
            $this->postJson('/api/login', $payload)->assertUnauthorized();
        }
        $this->postJson('/api/login', $payload)->assertTooManyRequests();
    }

    public function test_issued_token_authenticates_requests_to_me(): void
    {
        $this->userWithPermission('teacher@example.com', 'secret-password', 'Teacher', 'view-dashboard');
        $token = $this->postJson('/api/login', ['email' => 'teacher@example.com', 'password' => 'secret-password'])->json('token');

        $this->withToken($token)->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('user.email', 'teacher@example.com')
            ->assertJsonPath('roles', ['Teacher'])
            ->assertJsonPath('permissions', ['view-dashboard']);
        $this->flushHeaders();
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/me')->assertUnauthorized();
        $this->withToken('invalid-token')->getJson('/api/me')->assertUnauthorized();
    }

    public function test_logout_revokes_the_token(): void
    {
        $this->userWithPermission('teacher@example.com', 'secret-password', 'Teacher', 'view-dashboard');
        $token = $this->postJson('/api/login', ['email' => 'teacher@example.com', 'password' => 'secret-password'])->json('token');

        $this->withToken($token)->postJson('/api/logout')->assertOk()->assertJsonPath('ok', true);

        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/me')->assertUnauthorized();
        $this->postJson('/api/logout')->assertUnauthorized();
    }

    public function test_permissions_gate_protected_endpoints_per_role(): void
    {
        $this->userWithPermission('viewer@example.com', 'secret-password', 'Viewer', 'manage-students');

        $viewerToken = $this->postJson('/api/login', ['email' => 'viewer@example.com', 'password' => 'secret-password'])->json('token');
        $this->withToken($viewerToken)->getJson('/api/students/filter-options')->assertOk();
        $this->withToken($viewerToken)->getJson('/api/teachers')->assertForbidden();
        $this->withToken($viewerToken)->getJson('/api/fee-collections')->assertForbidden();
        $this->withToken($viewerToken)->getJson('/api/users')->assertForbidden();
    }

    public function test_public_endpoints_work_without_login(): void
    {
        $this->getJson('/api/health')->assertOk()->assertJsonPath('ok', true);
        $this->getJson('/api/notices-public')->assertOk();
        $this->getJson('/api/website')->assertOk();
    }

    private function userWithPermission(string $email, string $password, string $roleName, string $permissionName): User
    {
        $permission = Permission::query()->firstOrCreate(['name' => $permissionName, 'guard_name' => 'web']);
        $role = Role::query()->firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        $user = User::factory()->create(['email' => $email, 'password' => Hash::make($password)]);
        $user->assignRole($role);

        return $user;
    }
}
