<?php

namespace Tests\Feature;

use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class StudentAttendanceWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_attendance_can_be_saved_edited_soft_deleted_and_restored(): void
    {
        $this->authenticateWithAttendancePermission();
        $class = SchoolClass::query()->create(['name' => 'Workflow Class']);
        $student = Student::query()->create(['name' => 'Workflow Student', 'class_id' => $class->id, 'roll_no' => '17']);
        $payload = [
            'student_id' => $student->id,
            'class_id' => $class->id,
            'date' => '2026-11-10',
            'status' => 'present',
        ];

        $created = $this->postJson('/api/attendances', $payload)
            ->assertCreated()
            ->assertJsonPath('student.name', 'Workflow Student');
        $recordId = (int) $created->json('id');
        $this->assertDatabaseHas('attendances', [
            'id' => $recordId,
            'student_id' => $student->id,
            'class_id' => $class->id,
            'date' => '2026-11-10',
            'status' => 'present',
        ]);

        $this->putJson("/api/attendances/$recordId", [...$payload, 'status' => 'late'])
            ->assertOk()
            ->assertJsonPath('status', 'late');
        $this->getJson("/api/attendances?date=2026-11-10&class_id=$class->id")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $recordId)
            ->assertJsonPath('data.0.status', 'late');

        $this->deleteJson("/api/attendances/$recordId")->assertOk();
        $this->assertNotNull(DB::table('attendances')->where('id', $recordId)->value('deleted_at'));
        $this->getJson("/api/attendances?date=2026-11-10&class_id=$class->id")
            ->assertOk()
            ->assertJsonCount(0, 'data');
        $this->getJson('/api/attendances?trash=1&date=2026-11-10')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.student.name', 'Workflow Student')
            ->assertJsonPath('data.0.student.school_class.name', 'Workflow Class');

        $this->postJson('/api/attendances/restore', ['ids' => [$recordId]])
            ->assertOk()
            ->assertJsonPath('restored', 1);
        $this->assertNull(DB::table('attendances')->where('id', $recordId)->value('deleted_at'));
        $this->getJson("/api/attendances?date=2026-11-10&class_id=$class->id")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.status', 'late');
    }

    public function test_saving_a_soft_deleted_student_date_restores_and_updates_its_existing_row(): void
    {
        $this->authenticateWithAttendancePermission();
        $student = Student::query()->create(['name' => 'Restore On Save Student']);
        $payload = [
            'student_id' => $student->id,
            'date' => '2026-11-10',
            'status' => 'present',
        ];
        $created = $this->postJson('/api/attendances', $payload)->assertCreated();
        $recordId = (int) $created->json('id');
        $this->deleteJson("/api/attendances/$recordId")->assertOk();

        $this->postJson('/api/attendances', [...$payload, 'status' => 'absent'])
            ->assertOk()
            ->assertJsonPath('id', $recordId)
            ->assertJsonPath('status', 'absent');

        $this->assertSame(1, DB::table('attendances')->where('student_id', $student->id)->where('date', '2026-11-10')->count());
        $this->assertNull(DB::table('attendances')->where('id', $recordId)->value('deleted_at'));
    }

    private function authenticateWithAttendancePermission(): void
    {
        $permission = Permission::query()->create(['name' => 'manage-attendance', 'guard_name' => 'web']);
        $role = Role::query()->create(['name' => 'attendance-manager', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        $user = User::factory()->create();
        $user->assignRole($role);

        Sanctum::actingAs($user, ['*']);
    }
}
