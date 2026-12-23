<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\FeeStructure;
use App\Models\SchoolClass;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class YearRolloverController extends Controller
{
    /**
     * Start a new academic year by copying the class set-up of an existing one:
     * classes, sections, class subjects and (optionally) fee structures.
     * Students, routines, exams and payments are never copied; use promotion for students.
     */
    public function store(Request $request): JsonResponse
    {
        $v = $request->validate([
            'from_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'name' => ['required', 'string', 'max:255', 'unique:academic_years,name'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'make_current' => ['sometimes', 'boolean'],
            'copy_fees' => ['sometimes', 'boolean'],
        ]);

        $summary = DB::transaction(function () use ($v, $request) {
            $year = AcademicYear::create([
                'name' => $v['name'],
                'start_date' => $v['start_date'],
                'end_date' => $v['end_date'],
                'is_current' => $request->boolean('make_current'),
            ]);

            $classMap = [];
            $sections = 0;
            $sourceClasses = SchoolClass::query()
                ->where('academic_year_id', $v['from_year_id'])
                ->with(['sections', 'subjects:id'])
                ->orderBy('sort_order')->orderBy('id')
                ->get();
            foreach ($sourceClasses as $class) {
                $copy = SchoolClass::create(['name' => $class->name, 'sort_order' => $class->sort_order, 'academic_year_id' => $year->id]);
                $classMap[$class->id] = $copy->id;
                foreach ($class->sections as $section) {
                    $copy->sections()->create(['name' => $section->name]);
                    $sections++;
                }
                $copy->subjects()->sync($class->subjects->pluck('id')->all());
            }

            $fees = 0;
            if ($request->boolean('copy_fees', true)) {
                $structures = FeeStructure::query()
                    ->where('academic_year_id', $v['from_year_id'])
                    ->with('monthlyOverrides')
                    ->get();
                foreach ($structures as $structure) {
                    if ($structure->class_id !== null && ! isset($classMap[$structure->class_id])) {
                        continue;
                    }
                    $copy = FeeStructure::create([
                        'academic_year_id' => $year->id,
                        'class_id' => $structure->class_id === null ? null : $classMap[$structure->class_id],
                        'admission_fee' => $structure->admission_fee,
                        'monthly_tuition' => $structure->monthly_tuition,
                        'exam_fee' => $structure->exam_fee,
                        'other_fee' => $structure->other_fee,
                    ]);
                    foreach ($structure->monthlyOverrides as $override) {
                        $copy->monthlyOverrides()->create(['month' => $override->month, 'monthly_tuition' => $override->monthly_tuition]);
                    }
                    $fees++;
                }
            }

            return ['year' => $year->fresh(), 'copied' => ['classes' => count($classMap), 'sections' => $sections, 'fee_structures' => $fees]];
        });

        return response()->json($summary, 201);
    }
}
