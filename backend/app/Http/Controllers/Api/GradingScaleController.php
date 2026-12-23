<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SchoolSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class GradingScaleController extends Controller
{
    public const DEFAULT_SCALE = [
        ['min_percent' => 80, 'grade' => 'A+', 'point' => 5],
        ['min_percent' => 70, 'grade' => 'A', 'point' => 4],
        ['min_percent' => 60, 'grade' => 'B', 'point' => 3],
        ['min_percent' => 50, 'grade' => 'C', 'point' => 2],
        ['min_percent' => 40, 'grade' => 'D', 'point' => 1],
        ['min_percent' => 0, 'grade' => 'F', 'point' => 0],
    ];

    public function index()
    {
        $scale = SchoolSetting::first()?->grading_scale;

        return response()->json(['scale' => $scale ?: self::DEFAULT_SCALE]);
    }

    public function update(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'scale' => ['required', 'array', 'min:2', 'max:20'],
            'scale.*.min_percent' => ['required', 'numeric', 'between:0,100'],
            'scale.*.grade' => ['required', 'string', 'max:10'],
            'scale.*.point' => ['required', 'numeric', 'between:0,10'],
        ]);

        $validator->after(function ($validator) use ($request) {
            $scale = $request->input('scale', []);
            $rows = is_array($scale) ? array_values(array_filter($scale, 'is_array')) : [];
            $thresholds = array_map(fn ($row) => (float) ($row['min_percent'] ?? -1), $rows);
            $grades = array_map(fn ($row) => mb_strtolower(trim((string) ($row['grade'] ?? ''))), $rows);

            if (count($thresholds) !== count(array_unique($thresholds))) {
                $validator->errors()->add('scale', 'Each minimum percentage must be unique.');
            }

            if (count($grades) !== count(array_unique($grades))) {
                $validator->errors()->add('scale', 'Each grade label must be unique.');
            }

            if (! in_array(0.0, $thresholds, true)) {
                $validator->errors()->add('scale', 'Add a grade row with a 0% minimum to cover every score.');
            }
        });

        $data = $validator->validate();
        $scale = collect($data['scale'])
            ->map(fn ($row) => ['min_percent' => (float) $row['min_percent'], 'grade' => trim($row['grade']), 'point' => (float) $row['point']])
            ->sortByDesc('min_percent')
            ->values()
            ->all();

        $setting = SchoolSetting::firstOrCreate(['id' => 1]);
        $setting->update(['grading_scale' => $scale]);

        return response()->json(['scale' => $setting->grading_scale]);
    }
}
