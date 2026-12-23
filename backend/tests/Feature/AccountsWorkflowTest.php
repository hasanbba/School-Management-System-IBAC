<?php

namespace Tests\Feature;

use App\Models\Transaction;
use App\Models\TransactionCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AccountsWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_accounts_endpoints_require_authentication_and_manage_accounts_permission(): void
    {
        $this->getJson('/api/transactions')->assertUnauthorized();

        Sanctum::actingAs(User::factory()->create(), ['*']);
        $this->getJson('/api/transactions')->assertForbidden();
        $this->postJson('/api/transactions', [])->assertForbidden();
        $this->getJson('/api/transaction-categories')->assertForbidden();
        $this->postJson('/api/transaction-categories', ['type' => 'income', 'name' => 'Fees'])->assertForbidden();
    }

    public function test_transaction_can_be_created_updated_and_listed(): void
    {
        $this->authenticateWithAccountsPermission();
        $this->category('income', 'Tuition');

        $created = $this->postJson('/api/transactions', [
            'type' => 'income',
            'category' => 'Tuition',
            'title' => 'January fees',
            'amount' => 5000,
            'date' => '2026-01-10',
            'description' => 'Monthly collection',
        ])->assertCreated()->assertJsonPath('title', 'January fees');
        $id = $created->json('id');

        $this->putJson("/api/transactions/$id", [
            'type' => 'income',
            'category' => 'Tuition',
            'title' => 'January fees (corrected)',
            'amount' => 5500,
            'date' => '2026-01-11',
        ])->assertOk();

        $this->assertDatabaseHas('transactions', ['id' => $id, 'title' => 'January fees (corrected)', 'amount' => 5500]);
        $this->getJson('/api/transactions')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson("/api/transactions/$id")->assertOk()->assertJsonPath('title', 'January fees (corrected)');
    }

    public function test_transaction_validation_rejects_bad_amounts_dates_and_categories(): void
    {
        $this->authenticateWithAccountsPermission();
        $this->category('income', 'Tuition');
        $this->category('expense', 'Salary');
        $this->category('expense', 'Archived', false);
        $valid = ['type' => 'income', 'category' => 'Tuition', 'title' => 'Fees', 'amount' => 100, 'date' => '2026-01-10'];

        $this->postJson('/api/transactions', [])
            ->assertUnprocessable()->assertJsonValidationErrors(['type', 'category', 'title', 'amount', 'date']);
        $this->postJson('/api/transactions', [...$valid, 'amount' => 0])->assertUnprocessable()->assertJsonValidationErrors('amount');
        $this->postJson('/api/transactions', [...$valid, 'amount' => -10])->assertUnprocessable()->assertJsonValidationErrors('amount');
        $this->postJson('/api/transactions', [...$valid, 'date' => 'not-a-date'])->assertUnprocessable()->assertJsonValidationErrors('date');
        $this->postJson('/api/transactions', [...$valid, 'type' => 'transfer'])->assertUnprocessable()->assertJsonValidationErrors('type');
        $this->postJson('/api/transactions', [...$valid, 'category' => 'Salary'])->assertUnprocessable()->assertJsonValidationErrors('category');
        $this->postJson('/api/transactions', [...$valid, 'type' => 'expense', 'category' => 'Archived'])
            ->assertUnprocessable()->assertJsonValidationErrors('category');
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_transactions_can_be_filtered_by_type(): void
    {
        $this->authenticateWithAccountsPermission();
        Transaction::query()->create(['type' => 'income', 'category' => 'Tuition', 'title' => 'In', 'amount' => 100, 'date' => '2026-01-01']);
        Transaction::query()->create(['type' => 'expense', 'category' => 'Salary', 'title' => 'Out', 'amount' => 40, 'date' => '2026-01-02']);

        $this->getJson('/api/transactions?type=expense')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.title', 'Out');
        $this->getJson('/api/transactions?search=In')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.title', 'In');
    }

    public function test_transactions_are_soft_deleted_listed_in_trash_and_restored(): void
    {
        $this->authenticateWithAccountsPermission();
        $transaction = Transaction::query()->create(['type' => 'expense', 'category' => 'Salary', 'title' => 'Trash me', 'amount' => 40, 'date' => '2026-01-02']);

        $this->deleteJson("/api/transactions/$transaction->id")->assertOk();
        $this->assertSoftDeleted('transactions', ['id' => $transaction->id]);
        $this->getJson('/api/transactions')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/transactions?trash=1')->assertOk()->assertJsonCount(1, 'data');

        $this->postJson('/api/transactions/restore', ['ids' => [9999]])->assertUnprocessable()->assertJsonValidationErrors('ids.0');
        $this->postJson('/api/transactions/restore', [])->assertUnprocessable()->assertJsonValidationErrors('ids');
        $this->postJson('/api/transactions/restore', ['ids' => [$transaction->id]])->assertOk()->assertJsonPath('restored', 1);

        $this->assertNotSoftDeleted('transactions', ['id' => $transaction->id]);
        $this->getJson('/api/transactions')->assertOk()->assertJsonCount(1, 'data');
        $this->assertDatabaseHas('activity_logs', ['action' => 'restored', 'subject_label' => 'Trash me']);
    }

    public function test_category_can_be_created_and_duplicates_are_rejected_per_type(): void
    {
        $this->authenticateWithAccountsPermission();

        $this->postJson('/api/transaction-categories', ['type' => 'income', 'name' => '  Scholarship  '])
            ->assertCreated()->assertJsonPath('name', 'Scholarship')->assertJsonPath('is_active', true);
        $this->postJson('/api/transaction-categories', ['type' => 'income', 'name' => 'Scholarship'])
            ->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->postJson('/api/transaction-categories', ['type' => 'expense', 'name' => 'Scholarship'])->assertCreated();
        $this->postJson('/api/transaction-categories', ['type' => 'bogus', 'name' => ''])
            ->assertUnprocessable()->assertJsonValidationErrors(['type', 'name']);

        $this->postJson('/api/transaction-categories', ['type' => 'income', 'name' => 'Donation'])
            ->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->assertDatabaseHas('transaction_categories', ['type' => 'income', 'name' => 'Scholarship']);
        $this->assertDatabaseHas('transaction_categories', ['type' => 'expense', 'name' => 'Scholarship']);
        $this->assertDatabaseCount('transaction_categories', 15);
    }

    public function test_renaming_a_category_updates_its_existing_transactions(): void
    {
        $this->authenticateWithAccountsPermission();
        $category = $this->category('income', 'Old Name');
        $transaction = Transaction::query()->create(['type' => 'income', 'category' => 'Old Name', 'title' => 'Linked', 'amount' => 10, 'date' => '2026-01-01']);
        $unrelated = Transaction::query()->create(['type' => 'expense', 'category' => 'Old Name', 'title' => 'Other type', 'amount' => 10, 'date' => '2026-01-01']);

        $this->putJson("/api/transaction-categories/$category->id", ['type' => 'income', 'name' => 'New Name'])
            ->assertOk()->assertJsonPath('name', 'New Name');

        $this->assertSame('New Name', $transaction->fresh()->category);
        $this->assertSame('Old Name', $unrelated->fresh()->category);
        $this->assertDatabaseHas('activity_logs', ['action' => 'updated', 'subject_label' => 'Linked']);
    }

    public function test_archived_category_cannot_be_used_until_it_is_restored(): void
    {
        $this->authenticateWithAccountsPermission();
        $category = $this->category('income', 'Seasonal');
        $payload = ['type' => 'income', 'category' => 'Seasonal', 'title' => 'Fees', 'amount' => 100, 'date' => '2026-01-10'];

        $this->deleteJson("/api/transaction-categories/$category->id")->assertOk()->assertJsonPath('is_active', false);
        $this->postJson('/api/transactions', $payload)->assertUnprocessable()->assertJsonValidationErrors('category');

        $this->postJson("/api/transaction-categories/$category->id/restore")->assertOk()->assertJsonPath('is_active', true);
        $this->postJson('/api/transactions', $payload)->assertCreated();
        $this->assertDatabaseHas('transaction_categories', ['id' => $category->id]);
    }

    private function category(string $type, string $name, bool $active = true): TransactionCategory
    {
        return TransactionCategory::query()->updateOrCreate(['type' => $type, 'name' => $name], ['is_active' => $active]);
    }

    private function authenticateWithAccountsPermission(): User
    {
        $permission = Permission::query()->create(['name' => 'manage-accounts', 'guard_name' => 'web']);
        $role = Role::query()->create(['name' => 'accounts-manager', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        $user = User::factory()->create();
        $user->assignRole($role);

        Sanctum::actingAs($user, ['*']);

        return $user;
    }
}
