<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\FeeStructure;
use App\Support\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class FeeStructureController extends Controller
{
    public function index()
    {
        $structures = FeeStructure::with(['schoolClass:id,name', 'academicYear:id,name', 'monthlyOverrides'])
            ->orderByDesc('academic_year_id')
            ->orderBy('class_id')
            ->orderByDesc('id')
            ->get();

        return response()->json(['data' => $structures]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'class_id' => ['required', 'integer', 'exists:school_classes,id'],
            'admission_fee' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'monthly_tuition' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'exam_fee' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'other_fee' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
        ]);
        $data['other_fee'] = $data['other_fee'] ?? 0;

        $structure = FeeStructure::where('academic_year_id', $data['academic_year_id'])
            ->where('class_id', $data['class_id'])
            ->orderByDesc('id')
            ->first();

        if ($structure) {
            $structure->update($data);
        } else {
            $structure = FeeStructure::create($data);
        }

        return response()->json($structure->load(['schoolClass:id,name', 'academicYear:id,name', 'monthlyOverrides']), $structure->wasRecentlyCreated ? 201 : 200);
    }

    public function storeMonthlyOverride(Request $request)
    {
        $data = $request->validate([
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'class_id' => ['required', 'integer', 'exists:school_classes,id'],
            'month' => ['required', 'integer', 'between:1,12'],
            'monthly_tuition' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
        ]);

        $structure = FeeStructure::where('academic_year_id', $data['academic_year_id'])
            ->where('class_id', $data['class_id'])
            ->orderByDesc('id')
            ->first();

        if (!$structure) {
            throw ValidationException::withMessages(['class_id' => 'Save the class fee structure for this academic year before adding a monthly amount.']);
        }

        $override = $structure->monthlyOverrides()->updateOrCreate(
            ['month' => $data['month']],
            ['monthly_tuition' => $data['monthly_tuition']],
        );

        return response()->json($override->load('feeStructure.schoolClass:id,name', 'feeStructure.academicYear:id,name'));
    }

    public function destroyMonthlyOverride(FeeStructure $feeStructure, int $month)
    {
        abort_unless($month >= 1 && $month <= 12, 404);
        $overrides = $feeStructure->monthlyOverrides()->where('month', $month)->get();
        $feeStructure->monthlyOverrides()->where('month', $month)->delete();
        foreach ($overrides as $override) {
            ActivityLogger::record('deleted', $override, ['old' => $override->getAttributes()]);
        }

        return response()->json(['ok' => true]);
    }

    public function quote(Request $request)
    {
        $data = $request->validate([
            'class_id' => ['required', 'integer', 'exists:school_classes,id'],
            'year' => ['required', 'integer', 'between:2000,2100'],
            'month' => ['required', 'integer', 'between:1,12'],
        ]);

        $year = (string) $data['year'];
        $academicYear = AcademicYear::query()
            ->where('name', $year)
            ->orWhereYear('start_date', $data['year'])
            ->orWhereYear('end_date', $data['year'])
            ->orderByRaw('CASE WHEN name = ? THEN 0 ELSE 1 END', [$year])
            ->first();

        $structureQuery = FeeStructure::with('monthlyOverrides')->where('class_id', $data['class_id']);
        if ($academicYear) {
            $structureQuery->where(function ($query) use ($academicYear) {
                $query->where('academic_year_id', $academicYear->id)->orWhereNull('academic_year_id');
            })->orderByRaw('CASE WHEN academic_year_id = ? THEN 0 ELSE 1 END', [$academicYear->id]);
        } else {
            $structureQuery->whereNull('academic_year_id');
        }
        $structure = $structureQuery->orderByDesc('id')->first();
        $override = $structure?->monthlyOverrides->firstWhere('month', (int) $data['month']);

        return response()->json([
            'academic_year_id' => $academicYear?->id,
            'structure_id' => $structure?->id,
            'admission_fee' => (float) ($structure->admission_fee ?? 0),
            'monthly_tuition' => (float) ($override->monthly_tuition ?? $structure->monthly_tuition ?? 0),
            'exam_fee' => (float) ($structure->exam_fee ?? 0),
            'other_fee' => (float) ($structure->other_fee ?? 0),
            'has_month_override' => (bool) $override,
        ]);
    }
}
