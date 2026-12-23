<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PromotionController extends Controller
{
    public function promote(Request $request)
    {
        $v = $request->validate([
            'from_year_id' => 'required|exists:academic_years,id',
            'to_year_id' => 'required|different:from_year_id|exists:academic_years,id',
            'class_id' => 'nullable|exists:school_classes,id',
        ]);

        $promoted = 0;
        $alreadyPromoted = 0;

        DB::transaction(function () use ($v, &$promoted, &$alreadyPromoted) {
            $toYear = AcademicYear::findOrFail($v['to_year_id']);
            $students = Student::with(['guardian', 'section'])->where('academic_year_id', $v['from_year_id']);
            if (! empty($v['class_id'])) {
                $students->where('class_id', $v['class_id']);
            }

            foreach ($students->get() as $student) {
                $currentClass = SchoolClass::find($student->class_id);
                if (! $currentClass || (int) $currentClass->academic_year_id !== (int) $v['from_year_id']) {
                    throw ValidationException::withMessages(['class_id' => 'A selected student is not assigned to a class in the source academic year.']);
                }

                $nextClass = SchoolClass::where('academic_year_id', $v['to_year_id'])
                    ->where('sort_order', '>', $currentClass->sort_order)
                    ->orderBy('sort_order')
                    ->first();
                $targetClass = $nextClass ?? SchoolClass::where('academic_year_id', $v['to_year_id'])
                    ->where('name', $currentClass->name)
                    ->first();

                if (! $targetClass) {
                    throw ValidationException::withMessages(['to_year_id' => 'The target academic year does not contain the required class.']);
                }

                $sectionName = $student->section?->name;
                $targetSection = $sectionName
                    ? $targetClass->sections()->where('name', $sectionName)->first()
                    : null;
                $newStudentId = $toYear->name.'-P'.str_pad((string) $student->id, 6, '0', STR_PAD_LEFT);
                $existing = Student::where('student_id', $newStudentId)->first();

                if ($existing) {
                    if ((int) $existing->academic_year_id !== (int) $v['to_year_id']) {
                        throw ValidationException::withMessages(['to_year_id' => 'A generated student ID already belongs to another academic year.']);
                    }
                    if ($student->user_id && ! $existing->user_id) {
                        $existing->forceFill(['user_id' => $student->user_id])->save();
                    }
                    $alreadyPromoted++;

                    continue;
                }

                $data = Arr::only($student->getAttributes(), $student->getFillable());
                $data['student_id'] = $newStudentId;
                $data['academic_year_id'] = $v['to_year_id'];
                $data['class_id'] = $targetClass->id;
                $data['section_id'] = $targetSection?->id;
                $data['roll_no'] = null;
                $data['user_id'] = $student->user_id;
                $data['promoted_from_id'] = $student->id;
                $newStudent = Student::create($data);

                if ($student->guardian) {
                    $guardianData = Arr::except($student->guardian->getAttributes(), ['id', 'student_id', 'created_at', 'updated_at']);
                    $newStudent->guardian()->create($guardianData);
                }

                $promoted++;
            }
        });

        return response()->json(['promoted' => $promoted, 'already_promoted' => $alreadyPromoted]);
    }
}
