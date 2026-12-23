<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\Exam;
use App\Models\FeeCollection;
use App\Models\Notice;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DashboardWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-06-15 10:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_dashboard_requires_authentication_and_view_dashboard_permission(): void
    {
        $this->getJson('/api/dashboard')->assertUnauthorized();

        Sanctum::actingAs(User::factory()->create(), ['*']);
        $this->getJson('/api/dashboard')->assertForbidden();
    }

    public function test_teachers_and_other_staff_without_finance_permissions_get_no_money_figures(): void
    {
        $student = Student::query()->create(['name' => 'Payer']);
        $this->fee($student, '2026-06-02', 500, 200);
        $this->transaction('income', 900, '2026-06-03');
        $this->transaction('expense', 300, '2026-06-04');
        $this->attendance($student, '2026-06-15', 'present');

        $this->actingAsDashboardViewer([]);
        $response = $this->getJson('/api/dashboard')->assertOk()
            ->assertJsonPath('access', ['fees' => false, 'accounts' => false])
            ->assertJsonPath('students', 1)
            ->assertJsonPath('attendance_today', 1);
        foreach (['fee_collected_month', 'fees_due', 'income', 'expense'] as $key) {
            $response->assertJsonMissingPath($key);
        }
        $response->assertJsonMissingPath('charts.finance');
        $this->assertCount(7, $response->json('charts.attendance'));
        foreach (['500', '900', '300', '200'] as $amount) {
            $this->assertStringNotContainsString('"'.$amount.'"', $response->getContent());
        }
    }

    public function test_each_finance_permission_unlocks_only_its_own_figures(): void
    {
        $student = Student::query()->create(['name' => 'Payer']);
        $this->fee($student, '2026-06-02', 500, 200);
        $this->transaction('income', 900, '2026-06-03');
        $this->transaction('expense', 300, '2026-06-04');

        $this->actingAsDashboardViewer(['manage-fees']);
        $fees = $this->getJson('/api/dashboard')->assertOk()
            ->assertJsonPath('access', ['fees' => true, 'accounts' => false])
            ->assertJsonPath('fee_collected_month', fn ($value) => (float) $value === 500.0)
            ->assertJsonPath('fees_due', fn ($value) => (float) $value === 200.0)
            ->assertJsonMissingPath('income')
            ->assertJsonMissingPath('expense');
        $this->assertSame(500.0, (float) $fees->json('charts.finance.5.fees'));
        $this->assertArrayNotHasKey('income', $fees->json('charts.finance.5'));

        $this->actingAsDashboardViewer(['manage-accounts']);
        $accounts = $this->getJson('/api/dashboard')->assertOk()
            ->assertJsonPath('access', ['fees' => false, 'accounts' => true])
            ->assertJsonPath('income', fn ($value) => (float) $value === 900.0)
            ->assertJsonPath('expense', fn ($value) => (float) $value === 300.0)
            ->assertJsonMissingPath('fees_due')
            ->assertJsonMissingPath('fee_collected_month');
        $this->assertArrayNotHasKey('fees', $accounts->json('charts.finance.5'));
        $this->assertSame(900.0, (float) $accounts->json('charts.finance.5.income'));
    }

    public function test_today_follows_the_school_timezone_not_utc(): void
    {
        $this->assertSame('Asia/Dhaka', config('app.timezone'));
        Carbon::setTestNow(Carbon::parse('2026-12-24 19:00:00', 'UTC'));
        $this->actingAsDashboardViewer([]);
        $student = Student::query()->create(['name' => 'Late Evening']);
        $this->attendance($student, '2026-12-25', 'present');

        $this->assertSame('2026-12-25', now()->toDateString());
        $this->getJson('/api/dashboard')->assertOk()->assertJsonPath('attendance_today', 1);
    }

    public function test_empty_dashboard_returns_zero_counts_and_full_length_charts(): void
    {
        $this->actingAsDashboardViewer();

        $response = $this->getJson('/api/dashboard')->assertOk();

        $response->assertJsonPath('students', 0)
            ->assertJsonPath('teachers', 0)
            ->assertJsonPath('classes', 0)
            ->assertJsonPath('exams', 0)
            ->assertJsonPath('attendance_today', 0)
            ->assertJsonPath('academic_year', null)
            ->assertJsonCount(7, 'charts.attendance')
            ->assertJsonCount(6, 'charts.finance')
            ->assertJsonCount(0, 'notices');
        $this->assertEquals(0, $response->json('fee_collected_month'));
        $this->assertEquals(0, $response->json('income'));
    }

    public function test_dashboard_summarises_school_totals(): void
    {
        $this->actingAsDashboardViewer();
        AcademicYear::query()->create(['name' => '2025', 'start_date' => '2025-01-01', 'end_date' => '2025-12-31', 'is_current' => false]);
        AcademicYear::query()->create(['name' => '2026', 'start_date' => '2026-01-01', 'end_date' => '2026-12-31', 'is_current' => true]);
        $class = SchoolClass::query()->create(['name' => 'Class 1']);
        $student = Student::query()->create(['name' => 'Counted', 'class_id' => $class->id]);
        Student::query()->create(['name' => 'Trashed'])->delete();
        Teacher::query()->create(['name' => 'Teacher One']);
        Teacher::query()->create(['name' => 'Teacher Two']);
        Exam::query()->create(['name' => 'Midterm']);
        Attendance::query()->create(['student_id' => $student->id, 'class_id' => $class->id, 'date' => '2026-06-15', 'status' => 'present']);
        Attendance::query()->create(['student_id' => $student->id, 'class_id' => $class->id, 'date' => '2026-06-14', 'status' => 'absent']);

        $this->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonPath('academic_year', '2026')
            ->assertJsonPath('students', 1)
            ->assertJsonPath('teachers', 2)
            ->assertJsonPath('classes', 1)
            ->assertJsonPath('exams', 1)
            ->assertJsonPath('attendance_today', 1);
    }

    public function test_dashboard_money_totals_and_monthly_finance_chart(): void
    {
        $this->actingAsDashboardViewer();
        $student = Student::query()->create(['name' => 'Payer']);
        $this->fee($student, '2026-06-05', 400, 100);
        $this->fee($student, '2026-06-20', 200, 0);
        $this->fee($student, '2026-05-10', 300, 50);
        $this->fee($student, '2025-11-01', 999, 0);
        $this->transaction('income', 1000, '2026-06-02');
        $this->transaction('expense', 250, '2026-06-03');
        $this->transaction('income', 500, '2026-04-10');
        $this->transaction('expense', 75, '2026-01-10');

        $response = $this->getJson('/api/dashboard')->assertOk();

        $this->assertEquals(600, $response->json('fee_collected_month'));
        $this->assertEquals(150, $response->json('fees_due'));
        $this->assertEquals(1500, $response->json('income'));
        $this->assertEquals(325, $response->json('expense'));

        $finance = collect($response->json('charts.finance'))->keyBy('month');
        $this->assertSame(['2026-01', '2026-02', '2026-03', '2026-04', '2026-05', '2026-06'], $finance->keys()->all());
        $this->assertEquals(['fees' => 600, 'income' => 1000, 'expense' => 250], collect($finance['2026-06'])->except('month')->all());
        $this->assertEquals(['fees' => 300, 'income' => 0, 'expense' => 0], collect($finance['2026-05'])->except('month')->all());
        $this->assertEquals(['fees' => 0, 'income' => 500, 'expense' => 0], collect($finance['2026-04'])->except('month')->all());
        $this->assertEquals(['fees' => 0, 'income' => 0, 'expense' => 75], collect($finance['2026-01'])->except('month')->all());
    }

    public function test_dashboard_attendance_chart_covers_the_last_seven_days(): void
    {
        $this->actingAsDashboardViewer();
        $class = SchoolClass::query()->create(['name' => 'Class 1']);
        $students = collect(range(1, 3))->map(fn (int $number) => Student::query()->create(['name' => "Student $number", 'class_id' => $class->id]));
        $this->attendance($students[0], '2026-06-15', 'present');
        $this->attendance($students[1], '2026-06-15', 'present');
        $this->attendance($students[2], '2026-06-15', 'absent');
        $this->attendance($students[0], '2026-06-12', 'leave');
        $this->attendance($students[0], '2026-06-09', 'present');
        $this->attendance($students[0], '2026-06-08', 'present');

        $chart = collect($this->getJson('/api/dashboard')->assertOk()->json('charts.attendance'));

        $this->assertSame(['2026-06-09', '2026-06-10', '2026-06-11', '2026-06-12', '2026-06-13', '2026-06-14', '2026-06-15'], $chart->pluck('date')->all());
        $byDate = $chart->keyBy('date');
        $this->assertEquals(['present' => 2, 'absent' => 1, 'leave' => 0], collect($byDate['2026-06-15'])->except('date')->all());
        $this->assertEquals(['present' => 0, 'absent' => 0, 'leave' => 1], collect($byDate['2026-06-12'])->except('date')->all());
        $this->assertEquals(['present' => 1, 'absent' => 0, 'leave' => 0], collect($byDate['2026-06-09'])->except('date')->all());
        $this->assertEquals(['present' => 0, 'absent' => 0, 'leave' => 0], collect($byDate['2026-06-13'])->except('date')->all());
    }

    public function test_dashboard_hides_expired_scheduled_and_student_only_notices(): void
    {
        $this->actingAsDashboardViewer();
        $make = fn (string $title, array $extra = []) => Notice::query()->create(array_merge(['title' => $title, 'body' => 'Body', 'is_published' => true, 'target' => 'all'], $extra));
        $make('Everyone');
        $make('Staff', ['target' => 'teachers']);
        $make('Ends today', ['expiry_date' => '2026-06-15']);
        $make('Students only', ['target' => 'students']);
        $make('Expired', ['expiry_date' => '2026-06-14']);
        $make('Scheduled', ['publish_date' => '2026-06-16']);
        $make('Draft', ['is_published' => false]);

        $titles = collect($this->getJson('/api/dashboard')->assertOk()->json('notices'))->pluck('title')->sort()->values()->all();

        $this->assertSame(['Ends today', 'Everyone', 'Staff'], $titles);
    }

    public function test_dashboard_lists_only_the_five_latest_published_notices(): void
    {
        $this->actingAsDashboardViewer();
        foreach (range(1, 7) as $number) {
            $notice = Notice::query()->create(['title' => "Notice $number", 'body' => 'Body', 'is_published' => true, 'publish_date' => '2026-06-01']);
            $notice->created_at = now()->addMinutes($number);
            $notice->save();
        }
        Notice::query()->create(['title' => 'Draft', 'body' => 'Body', 'is_published' => false]);

        $response = $this->getJson('/api/dashboard')->assertOk()->assertJsonCount(5, 'notices');

        $this->assertSame('Notice 7', $response->json('notices.0.title'));
        $this->assertNotContains('Draft', collect($response->json('notices'))->pluck('title')->all());
    }

    public function test_recent_activity_is_only_included_for_administrators(): void
    {
        $viewer = $this->actingAsDashboardViewer();
        ActivityLog::query()->delete();
        $this->getJson('/api/dashboard')->assertOk()->assertJsonMissingPath('recent_activity');

        $admin = User::factory()->create();
        $admin->assignRole(Role::query()->firstOrCreate(['name' => 'Admin', 'guard_name' => 'web'])->givePermissionTo('view-dashboard'));
        Sanctum::actingAs($admin, ['*']);
        Teacher::query()->create(['name' => 'Logged Teacher']);

        $response = $this->getJson('/api/dashboard')->assertOk()->assertJsonStructure(['recent_activity']);
        $this->assertLessThanOrEqual(6, count($response->json('recent_activity')));
        $this->assertNotSame($viewer->id, $admin->id);
    }

    private function fee(Student $student, string $date, float $paid, float $due): void
    {
        FeeCollection::query()->create([
            'student_id' => $student->id,
            'month' => 'June',
            'year' => 2026,
            'paid_amount' => $paid,
            'due_amount' => $due,
            'payment_date' => $date,
            'receipt_no' => 'RCP-'.uniqid(),
        ]);
    }

    private function transaction(string $type, float $amount, string $date): void
    {
        Transaction::query()->create(['type' => $type, 'category' => 'General', 'title' => ucfirst($type), 'amount' => $amount, 'date' => $date]);
    }

    private function attendance(Student $student, string $date, string $status): void
    {
        Attendance::query()->create(['student_id' => $student->id, 'class_id' => $student->class_id, 'date' => $date, 'status' => $status]);
    }

    /**
     * @param  list<string>  $extraPermissions  permissions besides view-dashboard
     */
    private function actingAsDashboardViewer(array $extraPermissions = ['manage-fees', 'manage-accounts']): User
    {
        $role = Role::query()->create(['name' => 'viewer-'.uniqid(), 'guard_name' => 'web']);
        foreach (['view-dashboard', ...$extraPermissions] as $name) {
            $role->givePermissionTo(Permission::query()->firstOrCreate(['name' => $name, 'guard_name' => 'web']));
        }
        $user = User::factory()->create();
        $user->assignRole($role);

        Sanctum::actingAs($user, ['*']);

        return $user;
    }
}
