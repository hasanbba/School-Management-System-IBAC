<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\ExamSubjectSetting;
use App\Support\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ExamSubjectSettingController extends Controller
{
    public function examOptions(): JsonResponse
    {
        return response()->json(['data' => Exam::query()->orderByDesc('id')->get(['id', 'name'])]);
    }

    public function index(Request $request): JsonResponse
    {
        $data = $request->validate(['exam_id' => 'required|integer|exists:exams,id']);
        $settings = ExamSubjectSetting::query()
            ->with('subject')
            ->where('exam_id', $data['exam_id'])
            ->get();

        return response()->json(['data' => $settings]);
    }

    public function save(Request $request): JsonResponse
    {
        $data = $request->validate([
            'exam_id' => 'required|integer|exists:exams,id',
            'subjects' => 'required|array|min:1|max:500',
            'subjects.*.subject_id' => ['required', 'integer', 'distinct', Rule::exists('subjects', 'id')],
            'subjects.*.full_mark' => 'nullable|numeric|gt:0|max:999999.99',
        ]);

        DB::transaction(function () use ($data): void {
            foreach ($data['subjects'] as $subject) {
                if ($subject['full_mark'] === null) {
                    $settings = ExamSubjectSetting::query()
                        ->where('exam_id', $data['exam_id'])
                        ->where('subject_id', $subject['subject_id'])
                        ->get();
                    ExamSubjectSetting::query()
                        ->where('exam_id', $data['exam_id'])
                        ->where('subject_id', $subject['subject_id'])
                        ->delete();
                    foreach ($settings as $setting) {
                        ActivityLogger::recordSnapshot('deleted', 'ExamSubjectSetting', $setting->id, $setting->subject?->name, ['old' => $setting->getAttributes()]);
                    }

                    continue;
                }
                ExamSubjectSetting::query()->updateOrCreate(
                    ['exam_id' => $data['exam_id'], 'subject_id' => $subject['subject_id']],
                    ['full_mark' => $subject['full_mark']],
                );
            }
        });

        return response()->json([
            'ok' => true,
            'data' => ExamSubjectSetting::query()->with('subject')->where('exam_id', $data['exam_id'])->get(),
        ]);
    }
}
