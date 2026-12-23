<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\FeeCollection;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class FeeCollectionWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_fee_endpoints_require_authentication_and_manage_fees_permission(): void
    {
        $this->getJson('/api/fee-collections')->assertUnauthorized();

        Sanctum::actingAs(User::factory()->create(), ['*']);
        $this->getJson('/api/fee-collections')->assertForbidden();
        $this->getJson('/api/fee-structures')->assertForbidden();
        $this->getJson('/api/fee-due')->assertForbidden();
    }

    public function test_fee_collection_can_be_recorded_with_generated_receipt_and_listed_with_student(): void
    {
        $this->authenticateWithFeePermission();
        $student = Student::query()->create(['name' => 'Fee Student']);

        $created = $this->postJson('/api/fee-collections', [
            'student_id' => $student->id,
            'month' => 'January',
            'year' => 2026,
            'tuition_fee' => 500,
            'total_amount' => 500,
            'paid_amount' => 300,
            'due_amount' => 200,
            'payment_method' => 'cash',
            'payment_date' => '2026-01-05',
        ])->assertCreated();

        $this->assertMatchesRegularExpression('/^RCP-\d{8}-\d{4}$/', $created->json('receipt_no'));
        $this->assertDatabaseHas('fee_collections', ['id' => $created->json('id'), 'student_id' => $student->id, 'paid_amount' => 300]);

        $this->postJson('/api/fee-collections', [
            'student_id' => $student->id,
            'month' => 'February',
            'year' => 2026,
            'paid_amount' => 100,
            'payment_date' => '2026-02-05',
            'receipt_no' => 'CUSTOM-001',
        ])->assertCreated()->assertJsonPath('receipt_no', 'CUSTOM-001');

        $this->getJson('/api/fee-collections')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.student.name', 'Fee Student');
    }

    public function test_fee_collection_rejects_invalid_payments(): void
    {
        $this->authenticateWithFeePermission();
        $student = Student::query()->create(['name' => 'Fee Student']);

        $this->postJson('/api/fee-collections', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['student_id', 'month', 'year', 'paid_amount']);

        $valid = ['student_id' => $student->id, 'month' => 'January', 'year' => 2026, 'total_amount' => 500, 'paid_amount' => 300];
        $this->postJson('/api/fee-collections', [...$valid, 'paid_amount' => -5])
            ->assertUnprocessable()->assertJsonValidationErrors('paid_amount');
        $this->postJson('/api/fee-collections', [...$valid, 'paid_amount' => 600])
            ->assertUnprocessable()->assertJsonValidationErrors('paid_amount');
        $this->postJson('/api/fee-collections', [...$valid, 'student_id' => 9999])
            ->assertUnprocessable()->assertJsonValidationErrors('student_id');
        $this->postJson('/api/fee-collections', [...$valid, 'month' => 'Janu'])
            ->assertUnprocessable()->assertJsonValidationErrors('month');

        $this->postJson('/api/fee-collections', [...$valid, 'receipt_no' => 'DUP-1'])->assertCreated();
        $this->postJson('/api/fee-collections', [...$valid, 'receipt_no' => 'DUP-1'])
            ->assertUnprocessable()->assertJsonValidationErrors('receipt_no');
        $this->assertDatabaseCount('fee_collections', 1);
    }

    public function test_fee_collection_calculates_due_on_the_server_and_records_receiver(): void
    {
        $user = $this->authenticateWithFeePermission();
        $student = Student::query()->create(['name' => 'Fee Student']);

        $this->postJson('/api/fee-collections', [
            'student_id' => $student->id,
            'month' => 'April',
            'year' => 2026,
            'total_amount' => 500,
            'paid_amount' => 300,
            'due_amount' => 0,
        ])->assertCreated()
            ->assertJsonPath('due_amount', 200)
            ->assertJsonPath('received_by', $user->id);
    }

    public function test_fee_collection_can_be_updated_and_deleted(): void
    {
        $this->authenticateWithFeePermission();
        $student = Student::query()->create(['name' => 'Fee Student']);
        $fee = FeeCollection::query()->create([
            'student_id' => $student->id,
            'month' => 'March',
            'year' => 2026,
            'paid_amount' => 100,
            'payment_date' => '2026-03-05',
            'receipt_no' => 'RCP-EDIT-1',
        ]);

        $this->putJson("/api/fee-collections/$fee->id", ['paid_amount' => 250])->assertOk();
        $this->assertDatabaseHas('fee_collections', ['id' => $fee->id, 'paid_amount' => 250]);

        $this->deleteJson("/api/fee-collections/$fee->id")->assertOk();
        $this->assertDatabaseMissing('fee_collections', ['id' => $fee->id]);
    }

    public function test_fee_structure_is_created_then_updated_for_the_same_class_and_year(): void
    {
        $this->authenticateWithFeePermission();
        $year = AcademicYear::query()->create(['name' => '2026', 'start_date' => '2026-01-01', 'end_date' => '2026-12-31']);
        $class = SchoolClass::query()->create(['name' => 'Class 1']);
        $payload = [
            'academic_year_id' => $year->id,
            'class_id' => $class->id,
            'admission_fee' => 1000,
            'monthly_tuition' => 500,
            'exam_fee' => 300,
        ];

        $this->postJson('/api/fee-structures', $payload)->assertCreated()->assertJsonPath('other_fee', 0);
        $this->postJson('/api/fee-structures', [...$payload, 'monthly_tuition' => 600])->assertOk();

        $this->assertDatabaseCount('fee_structures', 1);
        $this->assertDatabaseHas('fee_structures', ['class_id' => $class->id, 'monthly_tuition' => 600]);
        $this->getJson('/api/fee-structures')->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_fee_structure_rejects_negative_amounts_and_unknown_class(): void
    {
        $this->authenticateWithFeePermission();

        $this->postJson('/api/fee-structures', [
            'class_id' => 9999,
            'admission_fee' => -1,
            'monthly_tuition' => 'abc',
        ])->assertUnprocessable()->assertJsonValidationErrors(['academic_year_id', 'class_id', 'admission_fee', 'monthly_tuition', 'exam_fee']);
    }

    public function test_monthly_override_requires_structure_and_drives_the_quote(): void
    {
        $this->authenticateWithFeePermission();
        $year = AcademicYear::query()->create(['name' => '2026', 'start_date' => '2026-01-01', 'end_date' => '2026-12-31']);
        $class = SchoolClass::query()->create(['name' => 'Class 2']);
        $override = ['academic_year_id' => $year->id, 'class_id' => $class->id, 'month' => 3, 'monthly_tuition' => 750];

        $this->postJson('/api/fee-structures/monthly-overrides', $override)
            ->assertUnprocessable()->assertJsonValidationErrors('class_id');

        $structure = $this->postJson('/api/fee-structures', [
            'academic_year_id' => $year->id,
            'class_id' => $class->id,
            'admission_fee' => 1000,
            'monthly_tuition' => 500,
            'exam_fee' => 300,
        ])->assertCreated();

        $this->postJson('/api/fee-structures/monthly-overrides', [...$override, 'month' => 13])
            ->assertUnprocessable()->assertJsonValidationErrors('month');
        $this->postJson('/api/fee-structures/monthly-overrides', $override)->assertOk();

        $this->getJson("/api/fee-structures/quote?class_id=$class->id&year=2026&month=3")
            ->assertOk()
            ->assertJsonPath('monthly_tuition', 750)
            ->assertJsonPath('has_month_override', true)
            ->assertJsonPath('admission_fee', 1000);
        $this->getJson("/api/fee-structures/quote?class_id=$class->id&year=2026&month=4")
            ->assertOk()
            ->assertJsonPath('monthly_tuition', 500)
            ->assertJsonPath('has_month_override', false);

        $this->deleteJson('/api/fee-structures/'.$structure->json('id').'/monthly-overrides/3')->assertOk();
        $this->assertDatabaseCount('monthly_fee_overrides', 0);
        $this->deleteJson('/api/fee-structures/'.$structure->json('id').'/monthly-overrides/13')->assertNotFound();
    }

    public function test_fee_due_reports_paid_and_unpaid_students_for_a_month(): void
    {
        $this->authenticateWithFeePermission();
        $year = AcademicYear::query()->create(['name' => '2026', 'start_date' => '2026-01-01', 'end_date' => '2026-12-31']);
        $class = SchoolClass::query()->create(['name' => 'Class 3']);
        $this->postJson('/api/fee-structures', [
            'academic_year_id' => $year->id,
            'class_id' => $class->id,
            'admission_fee' => 0,
            'monthly_tuition' => 500,
            'exam_fee' => 0,
        ])->assertCreated();
        $paidStudent = Student::query()->create(['name' => 'Paid Student', 'class_id' => $class->id, 'academic_year_id' => $year->id]);
        $partialStudent = Student::query()->create(['name' => 'Partial Student', 'class_id' => $class->id, 'academic_year_id' => $year->id]);
        $unpaidStudent = Student::query()->create(['name' => 'Unpaid Student', 'class_id' => $class->id, 'academic_year_id' => $year->id]);
        foreach ([[$paidStudent, 500], [$partialStudent, 200]] as [$student, $amount]) {
            FeeCollection::query()->create([
                'student_id' => $student->id,
                'month' => 'January',
                'year' => 2026,
                'paid_amount' => $amount,
                'payment_date' => '2026-01-05',
                'receipt_no' => 'RCP-DUE-'.$student->id,
            ]);
        }

        $response = $this->getJson("/api/fee-due?year=2026&month=January&class_id=$class->id")->assertOk();
        $rows = collect($response->json('data'))->keyBy('student.name');

        $response->assertJsonPath('summary.total_students', 3)
            ->assertJsonPath('summary.total_paid', 700)
            ->assertJsonPath('summary.total_due', 800);
        $this->assertSame('Paid', $rows['Paid Student']['status']);
        $this->assertSame('Due', $rows['Partial Student']['status']);
        $this->assertEquals(300, $rows['Partial Student']['due_this']);
        $this->assertEquals(500, $rows['Unpaid Student']['due_this']);
        $this->assertSame('Unpaid Student', $response->json('data.0.student.name'));
    }

    public function test_fee_due_validates_month_and_class_filters(): void
    {
        $this->authenticateWithFeePermission();

        $this->getJson('/api/fee-due?month=Janu&class_id=9999&year=1999')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['month', 'class_id', 'year']);
    }

    private function authenticateWithFeePermission(): User
    {
        $permission = Permission::query()->create(['name' => 'manage-fees', 'guard_name' => 'web']);
        $role = Role::query()->create(['name' => 'fee-manager', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        $user = User::factory()->create();
        $user->assignRole($role);

        Sanctum::actingAs($user, ['*']);

        return $user;
    }
}
