<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\FeeCollection;
use App\Models\FeeStructure;
use App\Models\Student;
use Illuminate\Http\Request;

class FeeDueController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'year' => 'sometimes|integer|min:2000|max:2100',
            'month' => 'nullable|in:January,February,March,April,May,June,July,August,September,October,November,December',
            'class_id' => 'nullable|exists:school_classes,id',
        ]);
        $year = $request->filled('year') ? $request->integer('year') : now()->year;
        $month = $request->month; // e.g. January
        $class_id = $request->class_id;
        $students = Student::with(['schoolClass', 'guardian']);
        if ($class_id) {
            $students->where('class_id', $class_id);
        }
        $academicYearIds = AcademicYear::query()
            ->where(function ($query) use ($year) {
                $query->where('name', (string) $year)
                    ->orWhereYear('start_date', $year)
                    ->orWhereYear('end_date', $year);
            })
            ->pluck('id');
        if ($academicYearIds->isNotEmpty()) {
            $students->whereIn('academic_year_id', $academicYearIds);
        }
        $students = $students->get();
        $classIds = $students->pluck('class_id')->unique()->filter()->values();
        $structureYearIds = $academicYearIds->merge($students->pluck('academic_year_id'))->filter()->unique()->values();
        $structures = FeeStructure::with('monthlyOverrides')
            ->whereIn('class_id', $classIds)
            ->when($structureYearIds->isNotEmpty(), fn ($query) => $query->where(fn ($years) => $years->whereIn('academic_year_id', $structureYearIds)->orWhereNull('academic_year_id')),
                fn ($query) => $query->whereNull('academic_year_id'))
            ->orderByDesc('id')
            ->get();
        $structuresByKey = [];
        foreach ($structures as $item) {
            $key = $item->class_id.'|'.($item->academic_year_id ?? 'legacy');
            $structuresByKey[$key] ??= $item;
        }
        $out = [];
        $totalDue = 0;
        $totalPaid = 0;
        foreach ($students as $st) {
            $structureYearId = $st->academic_year_id ?: $academicYearIds->first();
            $structure = ($structureYearId ? ($structuresByKey[$st->class_id.'|'.$structureYearId] ?? null) : null)
                ?? ($structuresByKey[$st->class_id.'|legacy'] ?? null);
            $monthlyExpected = (float) ($structure->monthly_tuition ?? 0);
            $monthlyOverrides = $structure?->monthlyOverrides->keyBy('month') ?? collect();
            $monthlyAmount = fn (int $monthNumber) => (float) ($monthlyOverrides->get($monthNumber)?->monthly_tuition ?? $monthlyExpected);
            $query = FeeCollection::where('student_id', $st->id);
            if ($month && $year) {
                $query->where('month', $month)->where('year', $year);
            } elseif ($year) {
                $query->where('year', $year);
            }
            $paidThis = $query->sum('paid_amount');
            $paidThisYear = FeeCollection::where('student_id', $st->id)->where('year', $year)->sum('paid_amount');
            $annualExpected = collect(range(1, 12))->sum($monthlyAmount);
            $monthNumber = $month ? (array_search($month, ['January','February','March','April','May','June','July','August','September','October','November','December'], true) + 1) : null;
            $periodExpected = $month ? $monthlyAmount($monthNumber) : $annualExpected;
            $dueThis = $periodExpected - $paidThis;
            $dueAnnual = $annualExpected - $paidThisYear;
            if ($dueThis < 0) {
                $dueThis = 0;
            }
            if ($dueAnnual < 0) {
                $dueAnnual = 0;
            }
            $totalDue += $dueThis;
            $totalPaid += $paidThis;
            $out[] = [
                'student' => $st,
                'expected' => $periodExpected,
                'paid_this' => $paidThis,
                'due_this' => $dueThis,
                'annual_expected' => $annualExpected,
                'total_paid_all' => $paidThisYear,
                'due_annual' => $dueAnnual,
                'status' => $dueThis > 0 ? 'Due' : 'Paid',
                'last_payment' => FeeCollection::where('student_id', $st->id)->latest('payment_date')->first(),
            ];
        }
        // sort by due desc
        usort($out, fn ($a, $b) => $b['due_this'] <=> $a['due_this']);

        return response()->json([
            'year' => $year, 'month' => $month,
            'summary' => ['total_students' => count($out), 'total_due' => $totalDue, 'total_paid' => $totalPaid],
            'data' => $out,
        ]);
    }
}
