<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\ClassRoutine;
use App\Models\FeeCollection;
use App\Models\Notice;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class StudentWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_endpoints_require_authentication_and_manage_students_permission(): void
    {
        $this->getJson('/api/students')->assertUnauthorized();

        Sanctum::actingAs(User::factory()->create(), ['*']);
        $this->getJson('/api/students')->assertForbidden();
        $this->postJson('/api/students', ['name' => 'No Access'])->assertForbidden();
        $this->postJson('/api/promote', [])->assertForbidden();
        $this->assertDatabaseCount('students', 0);
    }

    public function test_student_can_be_registered_with_guardian_and_gets_an_automatic_student_id(): void
    {
        $this->authenticateWithStudentPermission();
        $class = SchoolClass::query()->create(['name' => 'Class 1']);

        $created = $this->postJson('/api/students', [
            'name' => 'Rakib Hasan',
            'class_id' => $class->id,
            'roll_no' => '7',
            'gender' => 'Male',
            'guardian' => ['father_name' => 'Abdul Hasan', 'guardian_phone' => '01700000000'],
        ])->assertCreated()
            ->assertJsonPath('name', 'Rakib Hasan')
            ->assertJsonPath('school_class.name', 'Class 1')
            ->assertJsonPath('guardian.father_name', 'Abdul Hasan');

        $this->assertMatchesRegularExpression('/^\d{4}-\d{4}$/', $created->json('student_id'));
        $this->assertDatabaseHas('guardians', ['student_id' => $created->json('id'), 'guardian_phone' => '01700000000']);
    }

    public function test_student_registration_is_validated(): void
    {
        $this->authenticateWithStudentPermission();
        $class = SchoolClass::query()->create(['name' => 'Class 1']);
        $otherClass = SchoolClass::query()->create(['name' => 'Class 2']);
        $section = Section::query()->create(['class_id' => $otherClass->id, 'name' => 'A']);
        Student::query()->create(['name' => 'Existing', 'student_id' => 'DUP-1']);
        $valid = ['name' => 'Valid Student', 'class_id' => $class->id];

        $this->postJson('/api/students', [])->assertUnprocessable()->assertJsonValidationErrors(['name', 'class_id']);
        $this->postJson('/api/students', [...$valid, 'class_id' => 9999])->assertUnprocessable()->assertJsonValidationErrors('class_id');
        $this->postJson('/api/students', [...$valid, 'name' => str_repeat('a', 256)])->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->postJson('/api/students', [...$valid, 'student_id' => 'DUP-1'])->assertUnprocessable()->assertJsonValidationErrors('student_id');
        $this->postJson('/api/students', [...$valid, 'date_of_birth' => 'not-a-date'])->assertUnprocessable()->assertJsonValidationErrors('date_of_birth');
        $this->postJson('/api/students', [...$valid, 'status' => 'graduated'])->assertUnprocessable()->assertJsonValidationErrors('status');
        $this->postJson('/api/students', [...$valid, 'academic_year_id' => 9999])->assertUnprocessable()->assertJsonValidationErrors('academic_year_id');
        $this->postJson('/api/students', [...$valid, 'section_id' => $section->id])->assertUnprocessable()->assertJsonValidationErrors('section_id');
        $this->postJson('/api/students', [...$valid, 'guardian' => ['father_phone' => str_repeat('1', 51)]])
            ->assertUnprocessable()->assertJsonValidationErrors('guardian.father_phone');
        $this->postJson('/api/students', [...$valid, 'guardian' => '{not json'])->assertUnprocessable()->assertJsonValidationErrors('guardian');
        $this->assertDatabaseCount('students', 1);
    }

    public function test_student_form_data_with_a_json_guardian_string_is_accepted(): void
    {
        $this->authenticateWithStudentPermission();
        $class = SchoolClass::query()->create(['name' => 'Class 1']);

        $this->post('/api/students', [
            'name' => 'Form Student',
            'class_id' => $class->id,
            'guardian' => json_encode(['father_name' => 'Form Father']),
        ], ['Accept' => 'application/json'])->assertCreated()->assertJsonPath('guardian.father_name', 'Form Father');
    }

    public function test_student_update_is_validated_but_allows_partial_changes(): void
    {
        $this->authenticateWithStudentPermission();
        $class = SchoolClass::query()->create(['name' => 'Class 1']);
        Student::query()->create(['name' => 'Other', 'student_id' => 'TAKEN-1']);
        $student = Student::query()->create(['name' => 'Editable', 'student_id' => 'MINE-1', 'class_id' => $class->id]);

        $this->putJson("/api/students/$student->id", ['roll_no' => '9'])->assertOk();
        $this->putJson("/api/students/$student->id", ['student_id' => 'MINE-1', 'name' => 'Renamed'])->assertOk();
        $this->putJson("/api/students/$student->id", ['name' => ''])->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->putJson("/api/students/$student->id", ['student_id' => 'TAKEN-1'])->assertUnprocessable()->assertJsonValidationErrors('student_id');
        $this->putJson("/api/students/$student->id", ['class_id' => 9999])->assertUnprocessable()->assertJsonValidationErrors('class_id');

        $this->assertDatabaseHas('students', ['id' => $student->id, 'name' => 'Renamed', 'roll_no' => '9', 'class_id' => $class->id]);
    }

    public function test_user_id_cannot_be_set_through_the_student_form(): void
    {
        $this->authenticateWithStudentPermission();
        $other = User::factory()->create();
        $class = SchoolClass::query()->create(['name' => 'Class 1']);

        $created = $this->postJson('/api/students', ['name' => 'Mass Assign', 'class_id' => $class->id, 'user_id' => $other->id])->assertCreated();

        $this->assertNull(Student::query()->findOrFail($created->json('id'))->user_id);
    }

    public function test_student_and_guardian_can_be_updated_and_viewed(): void
    {
        $this->authenticateWithStudentPermission();
        $student = Student::query()->create(['name' => 'Old Name']);
        $student->guardian()->create(['father_name' => 'Old Father']);

        $this->putJson("/api/students/$student->id", [
            'name' => 'New Name',
            'guardian' => ['father_name' => 'New Father', 'mother_name' => 'New Mother'],
        ])->assertOk()->assertJsonPath('name', 'New Name');

        $this->getJson("/api/students/$student->id")->assertOk()->assertJsonPath('name', 'New Name');
        $this->assertDatabaseHas('guardians', ['student_id' => $student->id, 'father_name' => 'New Father', 'mother_name' => 'New Mother']);
        $this->assertDatabaseCount('guardians', 1);
    }

    public function test_students_can_be_searched_and_filtered(): void
    {
        $this->authenticateWithStudentPermission();
        $first = SchoolClass::query()->create(['name' => 'Class 1']);
        $second = SchoolClass::query()->create(['name' => 'Class 2']);
        Student::query()->create(['name' => 'Alpha Student', 'student_id' => 'S-001', 'class_id' => $first->id]);
        Student::query()->create(['name' => 'Beta Student', 'student_id' => 'S-002', 'class_id' => $second->id, 'status' => 'inactive']);

        $this->getJson('/api/students')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/api/students?search=Alpha')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.student_id', 'S-001');
        $this->getJson("/api/students?class_id=$second->id")->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Beta Student');
        $this->getJson('/api/students?status=inactive')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/students/filter-options')
            ->assertOk()
            ->assertJsonCount(2, 'classes');
    }

    public function test_students_can_be_trashed_listed_in_trash_and_restored(): void
    {
        $this->authenticateWithStudentPermission();
        $one = Student::query()->create(['name' => 'Trash One']);
        $two = Student::query()->create(['name' => 'Trash Two']);
        $three = Student::query()->create(['name' => 'Trash Three']);

        $this->deleteJson("/api/students/$one->id")->assertOk()->assertJsonPath('deleted', 1);
        $this->postJson('/api/students/trash', ['ids' => [$two->id, $three->id]])->assertOk()->assertJsonPath('deleted', 2);
        $this->assertSoftDeleted('students', ['id' => $one->id]);
        $this->getJson('/api/students')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/students?trash=1')->assertOk()->assertJsonCount(3, 'data');

        $this->postJson("/api/students/$one->id/restore")->assertOk()->assertJsonPath('restored', 1);
        $this->postJson('/api/students/restore', ['ids' => [$two->id, $three->id]])->assertOk()->assertJsonPath('restored', 2);
        $this->getJson('/api/students')->assertOk()->assertJsonCount(3, 'data');

        $this->postJson('/api/students/trash', ['ids' => []])->assertUnprocessable()->assertJsonValidationErrors('ids');
        $this->deleteJson('/api/students/9999')->assertNotFound();
    }

    public function test_students_can_be_exported_to_csv_with_filters(): void
    {
        $this->authenticateWithStudentPermission();
        $class = SchoolClass::query()->create(['name' => 'Class 1']);
        $other = SchoolClass::query()->create(['name' => 'Class 2']);
        $student = Student::query()->create(['name' => 'Export Me', 'student_id' => 'EXP-1', 'class_id' => $class->id]);
        $student->guardian()->create(['father_name' => 'Export Father']);
        Student::query()->create(['name' => 'Skip Me', 'student_id' => 'EXP-2', 'class_id' => $other->id]);

        $csv = $this->get("/api/students/export?class_id=$class->id")->assertOk()->streamedContent();

        $this->assertStringContainsString('student_id,name,name_bangla', $csv);
        $this->assertStringContainsString('guardian__father_name', $csv);
        $this->assertStringContainsString('Export Me', $csv);
        $this->assertStringContainsString('Export Father', $csv);
        $this->assertStringNotContainsString('Skip Me', $csv);
    }

    public function test_students_can_be_imported_from_csv_with_guardians(): void
    {
        $this->authenticateWithStudentPermission();
        $class = SchoolClass::query()->create(['name' => 'Class 1']);
        $csv = "name,class_id,roll_no,guardian__father_name\r\n"
            ."Import One,$class->id,1,Father One\r\n"
            ."Import Two,$class->id,2,\r\n";

        $this->postJson('/api/students/import', ['file' => UploadedFile::fake()->createWithContent('students.csv', $csv)])
            ->assertOk()->assertJsonPath('imported', 2);

        $this->assertDatabaseHas('students', ['name' => 'Import One', 'class_id' => $class->id, 'status' => 'active']);
        $this->assertDatabaseHas('guardians', ['father_name' => 'Father One']);
        $this->assertDatabaseCount('guardians', 1);
    }

    public function test_csv_import_is_all_or_nothing_and_rejects_bad_files(): void
    {
        $this->authenticateWithStudentPermission();
        $class = SchoolClass::query()->create(['name' => 'Class 1']);
        Student::query()->create(['name' => 'Existing', 'student_id' => 'DUP-1']);

        $badRows = "name,class_id,student_id\r\nGood Row,$class->id,\r\nBad Class,9999,\r\nDuplicate Id,$class->id,DUP-1\r\n";
        $response = $this->postJson('/api/students/import', ['file' => UploadedFile::fake()->createWithContent('students.csv', $badRows)])
            ->assertUnprocessable();
        $this->assertCount(2, $response->json('errors'));
        $this->assertSame([3, 4], array_column($response->json('errors'), 'row'));
        $this->assertDatabaseMissing('students', ['name' => 'Good Row']);

        $this->postJson('/api/students/import', ['file' => UploadedFile::fake()->createWithContent('students.csv', "name,class_id,hacker\r\nX,$class->id,1\r\n")])
            ->assertUnprocessable()->assertJsonPath('message', 'Unsupported CSV column(s): hacker');
        $this->postJson('/api/students/import', ['file' => UploadedFile::fake()->createWithContent('students.csv', "name\r\nOnly Name\r\n")])
            ->assertUnprocessable()->assertJsonPath('message', 'CSV headers must include name and class_id.');
        $this->postJson('/api/students/import', [])->assertUnprocessable()->assertJsonValidationErrors('file');
    }

    public function test_students_are_promoted_to_the_next_class_once(): void
    {
        $this->authenticateWithStudentPermission();
        $from = AcademicYear::query()->create(['name' => '2026', 'start_date' => '2026-01-01', 'end_date' => '2026-12-31']);
        $to = AcademicYear::query()->create(['name' => '2027', 'start_date' => '2027-01-01', 'end_date' => '2027-12-31']);
        $classOne = SchoolClass::query()->create(['name' => '1', 'academic_year_id' => $from->id, 'sort_order' => 1]);
        $classTwo = SchoolClass::query()->create(['name' => '2', 'academic_year_id' => $from->id, 'sort_order' => 2]);
        $nextOne = SchoolClass::query()->create(['name' => '1', 'academic_year_id' => $to->id, 'sort_order' => 1]);
        $nextTwo = SchoolClass::query()->create(['name' => '2', 'academic_year_id' => $to->id, 'sort_order' => 2]);
        $section = Section::query()->create(['class_id' => $classOne->id, 'name' => 'A']);
        Section::query()->create(['class_id' => $nextTwo->id, 'name' => 'A']);
        $student = Student::query()->create(['name' => 'Promoted', 'class_id' => $classOne->id, 'section_id' => $section->id, 'academic_year_id' => $from->id, 'roll_no' => '5']);
        $student->guardian()->create(['father_name' => 'Promoted Father']);

        $payload = ['from_year_id' => $from->id, 'to_year_id' => $to->id];
        $this->postJson('/api/promote', $payload)->assertOk()->assertJsonPath('promoted', 1)->assertJsonPath('already_promoted', 0);

        $promoted = Student::query()->where('academic_year_id', $to->id)->firstOrFail();
        $this->assertSame($nextTwo->id, $promoted->class_id);
        $this->assertNotNull($promoted->section_id);
        $this->assertNull($promoted->roll_no);
        $this->assertSame('Promoted Father', $promoted->guardian->father_name);
        $this->assertSame($classOne->id, $student->fresh()->class_id);

        $this->postJson('/api/promote', $payload)->assertOk()->assertJsonPath('promoted', 0)->assertJsonPath('already_promoted', 1);
        $this->assertDatabaseCount('students', 2);
        $this->assertNotSame($nextOne->id, $promoted->class_id);
        $this->assertNotSame($classTwo->id, $promoted->class_id);
    }

    public function test_promotion_validates_years(): void
    {
        $this->authenticateWithStudentPermission();
        $year = AcademicYear::query()->create(['name' => '2026', 'start_date' => '2026-01-01', 'end_date' => '2026-12-31']);

        $this->postJson('/api/promote', ['from_year_id' => $year->id, 'to_year_id' => $year->id])
            ->assertUnprocessable()->assertJsonValidationErrors('to_year_id');
        $this->postJson('/api/promote', ['from_year_id' => 9999, 'to_year_id' => $year->id])
            ->assertUnprocessable()->assertJsonValidationErrors('from_year_id');
    }

    public function test_guardian_portal_user_sees_only_the_linked_student(): void
    {
        $this->authenticateWithStudentPermission();
        Role::query()->create(['name' => 'Guardian', 'guard_name' => 'web']);
        $class = SchoolClass::query()->create(['name' => 'Class 1']);
        $student = Student::query()->create(['name' => 'Portal Student', 'class_id' => $class->id]);
        $other = Student::query()->create(['name' => 'Other Student', 'class_id' => $class->id]);
        Attendance::query()->create(['student_id' => $student->id, 'class_id' => $class->id, 'date' => '2026-11-10', 'status' => 'present']);
        FeeCollection::query()->create(['student_id' => $student->id, 'month' => 'January', 'year' => 2026, 'paid_amount' => 400, 'payment_date' => '2026-01-05', 'receipt_no' => 'RCP-P-1']);
        FeeCollection::query()->create(['student_id' => $other->id, 'month' => 'January', 'year' => 2026, 'paid_amount' => 900, 'payment_date' => '2026-01-05', 'receipt_no' => 'RCP-P-2']);

        $this->postJson("/api/portal/students/$student->id/user", ['email' => 'guardian@example.com', 'password' => 'short'])
            ->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->postJson("/api/portal/students/$student->id/user", ['email' => 'guardian@example.com', 'password' => 'a-long-private-password'])
            ->assertOk();

        $guardian = User::query()->where('email', 'guardian@example.com')->firstOrFail();
        $this->assertTrue($guardian->hasRole('Guardian'));
        $this->assertSame($guardian->id, $student->fresh()->user_id);

        Sanctum::actingAs($guardian, ['*']);
        $this->getJson('/api/portal/me')
            ->assertOk()
            ->assertJsonPath('student.name', 'Portal Student')
            ->assertJsonPath('attendance.percent', 100)
            ->assertJsonCount(1, 'fees')
            ->assertJsonPath('fees.0.receipt_no', 'RCP-P-1');
        $teacher = Teacher::query()->create(['name' => 'Routine Teacher', 'salary' => 77000, 'nid' => '5544332211']);
        ClassRoutine::query()->create(['class_id' => $class->id, 'teacher_id' => $teacher->id, 'day_of_week' => 'Sunday', 'start_time' => '09:00:00', 'end_time' => '09:45:00']);
        $portal = $this->getJson('/api/portal/me')->assertOk();
        $this->assertSame('Routine Teacher', $portal->json('routines.0.teacher.name'));
        $this->assertStringNotContainsString('77000', $portal->getContent());
        $this->assertStringNotContainsString('5544332211', $portal->getContent());
        $this->getJson('/api/students')->assertForbidden();

        Sanctum::actingAs(User::factory()->create(), ['*']);
        $this->getJson('/api/portal/me')->assertNotFound();
    }

    public function test_recreating_a_portal_login_replaces_the_old_one_instead_of_orphaning_it(): void
    {
        $this->authenticateWithStudentPermission();
        Role::query()->create(['name' => 'Guardian', 'guard_name' => 'web']);
        $student = Student::query()->create(['name' => 'Portal Student']);
        $other = Student::query()->create(['name' => 'Other Student']);

        $this->postJson("/api/portal/students/$student->id/user", ['email' => 'old@example.com', 'password' => 'a-long-private-password'])->assertOk();
        $this->postJson("/api/portal/students/$other->id/user", ['email' => 'taken@example.com', 'password' => 'a-long-private-password'])->assertOk();
        $old = User::query()->where('email', 'old@example.com')->firstOrFail();
        $old->createToken('portal');

        $this->postJson("/api/portal/students/$student->id/user", ['email' => 'new@example.com', 'password' => 'another-long-password'])->assertOk();

        $this->assertSame(1, User::query()->where('name', 'Portal Student (Guardian)')->count());
        $this->assertDatabaseMissing('users', ['email' => 'old@example.com']);
        $this->assertSame($old->id, $student->fresh()->user_id);
        $this->assertSame('new@example.com', $old->fresh()->email);
        $this->assertTrue($old->fresh()->hasRole('Guardian'));
        $this->assertSame(0, $old->fresh()->tokens()->count());

        $this->postJson("/api/portal/students/$student->id/user", ['email' => 'new@example.com', 'password' => 'yet-another-long-password'])->assertOk();
        $this->postJson("/api/portal/students/$student->id/user", ['email' => 'taken@example.com', 'password' => 'yet-another-long-password'])
            ->assertUnprocessable()->assertJsonValidationErrors('email');
    }

    public function test_one_guardian_login_can_open_several_children(): void
    {
        $staff = $this->authenticateWithStudentPermission();
        Role::query()->create(['name' => 'Guardian', 'guard_name' => 'web']);
        $class = SchoolClass::query()->create(['name' => 'Class 1']);
        $elder = Student::query()->create(['name' => 'Elder', 'class_id' => $class->id]);
        $younger = Student::query()->create(['name' => 'Younger', 'class_id' => $class->id]);
        $stranger = Student::query()->create(['name' => 'Stranger', 'class_id' => $class->id]);
        FeeCollection::query()->create(['student_id' => $younger->id, 'month' => 'May', 'year' => 2026, 'paid_amount' => 300, 'payment_date' => '2026-05-05', 'receipt_no' => 'RCP-Y-1']);
        $this->postJson("/api/portal/students/$elder->id/user", ['email' => 'family@example.com', 'password' => 'a-long-private-password'])->assertOk();
        $guardian = User::query()->where('email', 'family@example.com')->firstOrFail();

        $this->postJson("/api/portal/students/$younger->id/link-user", ['email' => 'family@example.com'])->assertOk();
        $this->assertSame($guardian->id, $younger->fresh()->user_id);
        $this->postJson("/api/portal/students/$younger->id/link-user", ['email' => 'nobody@example.com'])->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->postJson("/api/portal/students/$younger->id/link-user", ['email' => $staff->email])->assertUnprocessable()->assertJsonValidationErrors('email');
        $other = User::factory()->create();
        $other->assignRole('Guardian');
        $stranger->update(['user_id' => $other->id]);
        $this->postJson("/api/portal/students/$stranger->id/link-user", ['email' => 'family@example.com'])->assertUnprocessable()->assertJsonValidationErrors('email');

        Sanctum::actingAs($guardian, ['*']);
        $default = $this->getJson('/api/portal/me')->assertOk()
            ->assertJsonPath('student.name', 'Elder')
            ->assertJsonCount(2, 'children');
        $this->assertSame(['Elder', 'Younger'], collect($default->json('children'))->pluck('name')->all());
        $this->getJson("/api/portal/me?student_id=$younger->id")->assertOk()
            ->assertJsonPath('student.name', 'Younger')
            ->assertJsonCount(1, 'fees')
            ->assertJsonPath('fees.0.receipt_no', 'RCP-Y-1');
        $this->getJson("/api/portal/me?student_id=$stranger->id")->assertNotFound();

        $younger->update(['status' => 'inactive']);
        $this->getJson('/api/portal/me')->assertOk()->assertJsonCount(1, 'children');
        $this->getJson("/api/portal/me?student_id=$younger->id")->assertNotFound();
    }

    public function test_guardian_portal_shows_current_notices_for_everyone_and_students_only(): void
    {
        Carbon::setTestNow('2026-12-15 10:00:00');
        $this->authenticateWithStudentPermission();
        Role::query()->create(['name' => 'Guardian', 'guard_name' => 'web']);
        $student = Student::query()->create(['name' => 'Portal Student']);
        $this->postJson("/api/portal/students/$student->id/user", ['email' => 'guardian@example.com', 'password' => 'a-long-private-password'])->assertOk();
        $this->portalNotice('For everyone');
        $this->portalNotice('For students', target: 'students');
        $this->portalNotice('For teachers', target: 'teachers');
        $this->portalNotice('Expired', expiryDate: '2026-12-14');
        $this->portalNotice('Scheduled', publishDate: '2026-12-20');
        $this->portalNotice('Draft', published: false);

        Sanctum::actingAs(User::query()->where('email', 'guardian@example.com')->firstOrFail(), ['*']);
        $response = $this->getJson('/api/portal/me')->assertOk()->assertJsonCount(2, 'notices');

        $this->assertEqualsCanonicalizing(['For everyone', 'For students'], collect($response->json('notices'))->pluck('title')->all());
        $this->assertSame(['id', 'title', 'body', 'publish_date', 'expiry_date'], array_keys($response->json('notices.0')));
        $this->assertStringNotContainsString('For teachers', $response->getContent());
        Carbon::setTestNow();
    }

    public function test_guardian_portal_lists_only_the_ten_latest_notices(): void
    {
        $this->authenticateWithStudentPermission();
        Role::query()->create(['name' => 'Guardian', 'guard_name' => 'web']);
        $student = Student::query()->create(['name' => 'Portal Student']);
        $this->postJson("/api/portal/students/$student->id/user", ['email' => 'guardian@example.com', 'password' => 'a-long-private-password'])->assertOk();
        foreach (range(1, 12) as $number) {
            $notice = $this->portalNotice("Notice $number");
            $notice->created_at = now()->addMinutes($number);
            $notice->save();
        }

        Sanctum::actingAs(User::query()->where('email', 'guardian@example.com')->firstOrFail(), ['*']);
        $response = $this->getJson('/api/portal/me')->assertOk()->assertJsonCount(10, 'notices');

        $this->assertSame('Notice 12', $response->json('notices.0.title'));
    }

    public function test_portal_password_must_be_at_least_twelve_characters(): void
    {
        $this->authenticateWithStudentPermission();
        Role::query()->create(['name' => 'Guardian', 'guard_name' => 'web']);
        $student = Student::query()->create(['name' => 'Portal Student']);
        $url = "/api/portal/students/$student->id/user";

        $this->postJson($url, ['email' => 'guardian@example.com', 'password' => '123456'])
            ->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->postJson($url, ['email' => 'guardian@example.com', 'password' => str_repeat('a', 11)])
            ->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->assertDatabaseMissing('users', ['email' => 'guardian@example.com']);
        $this->assertNull($student->fresh()->user_id);

        $this->postJson($url, ['email' => 'guardian@example.com', 'password' => str_repeat('a', 12)])->assertOk();
        $this->assertNotNull($student->fresh()->user_id);
    }

    public function test_portal_user_needs_a_unique_valid_email_and_an_existing_student(): void
    {
        $this->authenticateWithStudentPermission();
        Role::query()->create(['name' => 'Guardian', 'guard_name' => 'web']);
        User::factory()->create(['email' => 'taken@example.com']);
        $student = Student::query()->create(['name' => 'Portal Student']);
        $url = "/api/portal/students/$student->id/user";
        $password = 'a-long-private-password';

        $this->postJson($url, ['password' => $password])->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->postJson($url, ['email' => 'not-an-email', 'password' => $password])->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->postJson($url, ['email' => 'taken@example.com', 'password' => $password])->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->postJson('/api/portal/students/9999/user', ['email' => 'new@example.com', 'password' => $password])->assertNotFound();
        $this->assertNull($student->fresh()->user_id);
    }

    public function test_only_users_who_manage_students_can_create_portal_logins(): void
    {
        $student = Student::query()->create(['name' => 'Portal Student']);

        $this->postJson("/api/portal/students/$student->id/user", ['email' => 'a@example.com', 'password' => 'a-long-private-password'])->assertUnauthorized();

        Sanctum::actingAs(User::factory()->create(), ['*']);
        $this->postJson("/api/portal/students/$student->id/user", ['email' => 'a@example.com', 'password' => 'a-long-private-password'])->assertForbidden();
        $this->assertDatabaseMissing('users', ['email' => 'a@example.com']);
    }

    private function portalNotice(string $title, ?string $publishDate = null, ?string $expiryDate = null, bool $published = true, string $target = 'all'): Notice
    {
        return Notice::query()->create([
            'title' => $title,
            'body' => "$title body",
            'publish_date' => $publishDate,
            'expiry_date' => $expiryDate,
            'is_published' => $published,
            'target' => $target,
        ]);
    }

    private function authenticateWithStudentPermission(): User
    {
        $permission = Permission::query()->create(['name' => 'manage-students', 'guard_name' => 'web']);
        $role = Role::query()->create(['name' => 'student-manager', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        $user = User::factory()->create();
        $user->assignRole($role);

        Sanctum::actingAs($user, ['*']);

        return $user;
    }
}
