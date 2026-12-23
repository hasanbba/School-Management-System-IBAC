<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserRoleWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'a-long-private-password';

    public function test_user_and_role_endpoints_require_the_matching_permissions(): void
    {
        $this->getJson('/api/users')->assertUnauthorized();

        Sanctum::actingAs(User::factory()->create(), ['*']);
        $this->getJson('/api/users')->assertForbidden();
        $this->getJson('/api/roles')->assertForbidden();
        $this->getJson('/api/permissions')->assertForbidden();
    }

    public function test_admin_can_create_search_update_and_delete_users(): void
    {
        $this->actingAsAdmin();
        Role::query()->create(['name' => 'Teacher', 'guard_name' => 'web']);

        $created = $this->postJson('/api/users', [
            'name' => 'New Teacher',
            'email' => 'new@example.com',
            'password' => self::PASSWORD,
            'roles' => ['Teacher'],
        ])->assertCreated()->assertJsonPath('roles.0.name', 'Teacher');
        $id = $created->json('id');
        $this->assertTrue(Hash::check(self::PASSWORD, User::query()->findOrFail($id)->password));
        $this->assertArrayNotHasKey('password', $created->json());
        $this->assertDatabaseHas('activity_logs', ['subject_label' => 'New Teacher']);

        $this->getJson('/api/users?search=new@example')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/users?role=Teacher')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson("/api/users/$id")->assertOk()->assertJsonPath('email', 'new@example.com');

        $this->putJson("/api/users/$id", ['name' => 'Renamed Teacher'])->assertOk()->assertJsonPath('name', 'Renamed Teacher');
        $this->deleteJson("/api/users/$id")->assertOk();
        $this->assertDatabaseMissing('users', ['id' => $id]);
    }

    public function test_user_validation_rejects_weak_passwords_duplicates_and_unknown_roles(): void
    {
        $this->actingAsAdmin();
        User::factory()->create(['email' => 'taken@example.com']);
        $valid = ['name' => 'Someone', 'email' => 'someone@example.com', 'password' => self::PASSWORD];

        $this->postJson('/api/users', [])->assertUnprocessable()->assertJsonValidationErrors(['name', 'email', 'password']);
        $this->postJson('/api/users', [...$valid, 'password' => 'short'])->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->postJson('/api/users', [...$valid, 'email' => 'taken@example.com'])->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->postJson('/api/users', [...$valid, 'roles' => ['Ghost']])->assertUnprocessable()->assertJsonValidationErrors('roles.0');
        $this->assertDatabaseMissing('users', ['email' => 'someone@example.com']);
    }

    public function test_changing_a_password_signs_the_user_out_everywhere(): void
    {
        $this->actingAsAdmin();
        $user = User::factory()->create();
        $user->createToken('api');

        $this->putJson("/api/users/$user->id", ['password' => self::PASSWORD])->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->assertTrue(Hash::check(self::PASSWORD, $user->fresh()->password));
    }

    public function test_the_last_administrator_cannot_be_demoted_or_deleted(): void
    {
        $admin = $this->actingAsAdmin();

        $this->deleteJson("/api/users/$admin->id")->assertUnprocessable();
        $this->putJson("/api/users/$admin->id", ['roles' => []])->assertUnprocessable();
        $this->assertTrue($admin->fresh()->hasRole('Admin'));

        $second = User::factory()->create();
        $second->assignRole('Admin');
        $this->deleteJson("/api/users/$second->id")->assertOk();
    }

    public function test_non_admin_cannot_grant_roles_or_permissions_they_do_not_have(): void
    {
        $manager = $this->userWithPermissions('manager', ['manage-users', 'manage-roles', 'view-dashboard']);
        Role::query()->create(['name' => 'Admin', 'guard_name' => 'web']);
        Permission::query()->create(['name' => 'manage-fees', 'guard_name' => 'web']);
        Sanctum::actingAs($manager, ['*']);

        $this->postJson('/api/users', ['name' => 'Sneaky', 'email' => 'sneaky@example.com', 'password' => self::PASSWORD, 'roles' => ['Admin']])
            ->assertForbidden();
        $this->postJson('/api/roles', ['name' => 'Sneaky Role', 'permissions' => ['manage-fees']])->assertForbidden();
        $this->postJson('/api/roles', ['name' => 'Allowed Role', 'permissions' => ['view-dashboard']])->assertCreated();
        $this->assertDatabaseMissing('users', ['email' => 'sneaky@example.com']);
        $this->assertDatabaseMissing('roles', ['name' => 'Sneaky Role']);
    }

    public function test_roles_can_be_created_updated_and_deleted_but_admin_role_is_protected(): void
    {
        $this->actingAsAdmin();
        Permission::query()->create(['name' => 'manage-fees', 'guard_name' => 'web']);

        $role = $this->postJson('/api/roles', ['name' => 'Cashier', 'permissions' => ['manage-fees']])
            ->assertCreated()->assertJsonPath('permissions.0.name', 'manage-fees');
        $id = $role->json('id');
        $this->postJson('/api/roles', ['name' => 'Cashier'])->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->postJson('/api/roles', ['name' => 'Bad', 'permissions' => ['nope']])->assertUnprocessable()->assertJsonValidationErrors('permissions.0');

        $this->putJson("/api/roles/$id", ['name' => 'Senior Cashier', 'permissions' => []])
            ->assertOk()->assertJsonPath('name', 'Senior Cashier')->assertJsonCount(0, 'permissions');
        $this->getJson('/api/roles')->assertOk();
        $this->getJson('/api/permissions')->assertOk()->assertJsonFragment(['manage-fees']);

        $this->deleteJson("/api/roles/$id")->assertOk();
        $this->assertDatabaseMissing('roles', ['id' => $id]);

        $adminRoleId = Role::query()->where('name', 'Admin')->value('id');
        $this->putJson("/api/roles/$adminRoleId", ['name' => 'Renamed'])->assertUnprocessable();
        $this->deleteJson("/api/roles/$adminRoleId")->assertUnprocessable();
        $this->assertDatabaseHas('roles', ['id' => $adminRoleId, 'name' => 'Admin']);
    }

    private function actingAsAdmin(): User
    {
        $permissions = ['manage-users', 'manage-roles', 'view-dashboard'];
        foreach ($permissions as $name) {
            Permission::query()->firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }
        $role = Role::query()->firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        $role->syncPermissions(Permission::all());
        $admin = User::factory()->create();
        $admin->assignRole($role);
        Sanctum::actingAs($admin, ['*']);

        return $admin;
    }

    /**
     * @param  list<string>  $permissions
     */
    private function userWithPermissions(string $roleName, array $permissions): User
    {
        $role = Role::query()->create(['name' => $roleName, 'guard_name' => 'web']);
        foreach ($permissions as $name) {
            $role->givePermissionTo(Permission::query()->firstOrCreate(['name' => $name, 'guard_name' => 'web']));
        }
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }
}
