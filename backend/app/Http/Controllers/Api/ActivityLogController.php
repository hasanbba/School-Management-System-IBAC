<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()?->hasRole('Admin'), 403, 'Only administrators can view the activity log.');

        $query = ActivityLog::query();
        if ($request->filled('action') && in_array($request->query('action'), ['created', 'updated', 'deleted', 'restored'], true)) {
            $query->where('action', $request->query('action'));
        }
        if ($request->filled('search')) {
            $search = trim((string) $request->query('search'));
            $query->where(function ($builder) use ($search): void {
                $builder->where('actor_name', 'like', "%{$search}%")
                    ->orWhere('actor_email', 'like', "%{$search}%")
                    ->orWhere('subject_label', 'like', "%{$search}%")
                    ->orWhere('subject_type', 'like', "%{$search}%")
                    ->orWhere('subject_id', 'like', "%{$search}%");
            });
        }

        return response()->json($query->orderByDesc('id')->paginate(min(100, max(10, $request->integer('per_page', 25)))));
    }
}
