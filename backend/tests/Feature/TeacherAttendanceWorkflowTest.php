<?php

namespace Tests\Feature;

use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TeacherAttendanceWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_attendance_can_be_saved_edited_soft_deleted_and_restored(): void
    {
        $this->authenticateWithAttendancePermission();
        $teacher = Teacher::query()->create(['name' => 'Workflow Teacher']);
        $payload = [
            'teacher_id' => $teacher->id,
            'date' => '2026-11-10',
            'status' => 'present',
            'in_time' => '08:00',
            'out_time' => '15:00',
        ];

        $created = $this->postJson('/api/teacher-attendances', $payload)
            ->assertCreated()
            ->assertJsonPath('teacher.name', 'Workflow Teacher');
        $recordId = (int) $created->json('id');
        $this->assertDatabaseHas('teacher_attendances', [
            'id' => $recordId,
            'teacher_id' => $teacher->id,
            'date' => '2026-11-10',
            'status' => 'present',
        ]);

        $this->putJson("/api/teacher-attendances/$recordId", [
            ...$payload,
            'status' => 'leave',
            'in_time' => '08:30',
            'out_time' => '14:30',
        ])->assertOk()->assertJsonPath('status', 'leave');

        $this->getJson('/api/teacher-attendances?date=2026-11-10')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $recordId)
            ->assertJsonPath('data.0.status', 'leave');

        $this->deleteJson("/api/teacher-attendances/$recordId")->assertOk();
        $this->assertNotNull(DB::table('teacher_attendances')->where('id', $recordId)->value('deleted_at'));
        $this->getJson('/api/teacher-attendances?date=2026-11-10')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/teacher-attendances?trash=1&date=2026-11-10')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.teacher.name', 'Workflow Teacher');

        $this->postJson('/api/teacher-attendances/restore', ['ids' => [$recordId]])
            ->assertOk()
            ->assertJsonPath('restored', 1);
        $this->assertNull(DB::table('teacher_attendances')->where('id', $recordId)->value('deleted_at'));
        $this->getJson('/api/teacher-attendances?date=2026-11-10')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.status', 'leave');
    }

    public function test_saving_a_soft_deleted_teacher_date_restores_and_updates_its_existing_row(): void
    {
        $this->authenticateWithAttendancePermission();
        $teacher = Teacher::query()->create(['name' => 'Restore On Save Teacher']);
        $payload = [
            'teacher_id' => $teacher->id,
            'date' => '2026-11-10',
            'status' => 'present',
            'in_time' => '08:00',
            'out_time' => '15:00',
        ];
        $created = $this->postJson('/api/teacher-attendances', $payload)->assertCreated();
        $recordId = (int) $created->json('id');
        $this->deleteJson("/api/teacher-attendances/$recordId")->assertOk();

        $this->postJson('/api/teacher-attendances', [...$payload, 'status' => 'absent'])
            ->assertOk()
            ->assertJsonPath('id', $recordId)
            ->assertJsonPath('status', 'absent');

        $this->assertSame(1, DB::table('teacher_attendances')->where('teacher_id', $teacher->id)->where('date', '2026-11-10')->count());
        $this->assertNull(DB::table('teacher_attendances')->where('id', $recordId)->value('deleted_at'));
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
