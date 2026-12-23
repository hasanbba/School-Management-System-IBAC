<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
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
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $canSeeFees = (bool) $request->user()?->can('manage-fees');
        $canSeeAccounts = (bool) $request->user()?->can('manage-accounts');
        $today = now()->toDateString();
        $monthStart = now()->startOfMonth()->toDateString();
        $monthEnd = now()->endOfMonth()->toDateString();
        $attendanceStart = now()->subDays(6)->toDateString();
        $chartMonthStart = now()->subMonths(5)->startOfMonth()->toDateString();

        $attendanceGrouped = Attendance::query()
            ->whereBetween('date', [$attendanceStart, $today])
            ->selectRaw('DATE(date) as day, LOWER(status) as status, COUNT(*) as total')
            ->groupBy('day', 'status')
            ->get()
            ->groupBy('day');
        $attendanceChart = collect(range(6, 0))->map(function (int $daysAgo) use ($attendanceGrouped): array {
            $day = now()->subDays($daysAgo)->toDateString();
            $rows = $attendanceGrouped->get($day, collect())->keyBy('status');

            return [
                'date' => $day,
                'present' => (int) ($rows->get('present')?->total ?? 0),
                'absent' => (int) ($rows->get('absent')?->total ?? 0),
                'leave' => (int) ($rows->get('leave')?->total ?? 0),
            ];
        })->values();

        $financeGrouped = ! $canSeeAccounts ? collect() : Transaction::query()
            ->whereBetween('date', [$chartMonthStart, $monthEnd])
            ->selectRaw($this->yearMonthExpression('date').' as chart_month, type, SUM(amount) as total')
            ->groupBy('chart_month', 'type')
            ->get()
            ->groupBy('chart_month');
        $feesGrouped = ! $canSeeFees ? collect() : FeeCollection::query()
            ->whereBetween('payment_date', [$chartMonthStart, $monthEnd])
            ->selectRaw($this->yearMonthExpression('payment_date').' as chart_month, SUM(paid_amount) as total')
            ->groupBy('chart_month')
            ->get()
            ->keyBy('chart_month');
        $financeChart = collect(range(5, 0))->map(function (int $monthsAgo) use ($financeGrouped, $feesGrouped, $canSeeFees, $canSeeAccounts): array {
            $month = now()->subMonths($monthsAgo);
            $key = $month->format('Y-m');
            $entries = $financeGrouped->get($key, collect())->keyBy('type');

            return ['month' => $key]
                + ($canSeeFees ? ['fees' => (float) ($feesGrouped->get($key)?->total ?? 0)] : [])
                + ($canSeeAccounts ? ['income' => (float) ($entries->get('income')?->total ?? 0), 'expense' => (float) ($entries->get('expense')?->total ?? 0)] : []);
        })->values();

        $data = [
            'academic_year' => AcademicYear::query()->where('is_current', true)->value('name'),
            'students' => Student::query()->count(),
            'teachers' => Teacher::query()->count(),
            'classes' => SchoolClass::query()->count(),
            'exams' => Exam::query()->count(),
            'attendance_today' => Attendance::query()->whereDate('date', $today)->count(),
            'access' => ['fees' => $canSeeFees, 'accounts' => $canSeeAccounts],
            'charts' => ['attendance' => $attendanceChart],
            'notices' => Notice::currentlyVisible(['all', 'teachers'])->latest()->take(5)->get(['id', 'title', 'publish_date']),
        ];

        if ($canSeeFees) {
            $data['fee_collected_month'] = FeeCollection::query()->whereBetween('payment_date', [$monthStart, $monthEnd])->sum('paid_amount');
            $data['fees_due'] = FeeCollection::query()->sum('due_amount');
        }
        if ($canSeeAccounts) {
            $data['income'] = Transaction::query()->where('type', 'income')->sum('amount');
            $data['expense'] = Transaction::query()->where('type', 'expense')->sum('amount');
        }
        if ($canSeeFees || $canSeeAccounts) {
            $data['charts']['finance'] = $financeChart;
        }

        if ($request->user()?->hasRole('Admin')) {
            $data['recent_activity'] = ActivityLog::query()
                ->latest('id')
                ->take(6)
                ->get(['id', 'actor_name', 'action', 'subject_type', 'subject_label', 'created_at']);
        }

        return response()->json($data);
    }

    private function yearMonthExpression(string $column): string
    {
        return DB::connection()->getDriverName() === 'sqlite'
            ? "strftime('%Y-%m', {$column})"
            : "DATE_FORMAT({$column}, '%Y-%m')";
    }
}
