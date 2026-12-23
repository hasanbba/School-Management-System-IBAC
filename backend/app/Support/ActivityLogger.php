<?php

namespace App\Support;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class ActivityLogger
{
    private const SENSITIVE_KEYS = [
        'password', 'remember_token', 'api_token', 'access_token', 'refresh_token',
        'secret', 'private_key', 'recovery_code', 'api_key', 'client_secret',
    ];

    public static function record(string $action, Model $subject, array $changes = []): void
    {
        self::recordSnapshot($action, class_basename($subject), $subject->getKey(), self::labelFor($subject->getAttributes()), $changes);
    }

    public static function recordSnapshot(string $action, string $subjectType, int|string|null $subjectId, ?string $subjectLabel, array $changes = []): void
    {
        $request = app()->bound('request') ? request() : null;
        $actor = Auth::user();

        ActivityLog::query()->create([
            'actor_id' => $actor?->getAuthIdentifier(),
            'actor_name' => $actor?->name ?? 'System',
            'actor_email' => $actor?->email,
            'action' => $action,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId === null ? null : (string) $subjectId,
            'subject_label' => $subjectLabel,
            'changes' => self::safeChanges($changes),
            'ip_address' => $request?->ip(),
            'user_agent' => $request ? mb_substr((string) $request->userAgent(), 0, 1000) : null,
        ]);
    }

    public static function created(Model $model): void
    {
        self::record('created', $model, ['new' => $model->getAttributes()]);
    }

    public static function updated(Model $model): void
    {
        $changes = $model->getChanges();
        unset($changes['updated_at']);
        if ($changes === [] || array_diff(array_keys($changes), ['deleted_at']) === []) {
            return;
        }

        $old = [];
        foreach (array_keys($changes) as $key) {
            $old[$key] = $model->getRawOriginal($key);
        }

        self::record('updated', $model, ['old' => $old, 'new' => $changes]);
    }

    public static function deleted(Model $model): void
    {
        self::record('deleted', $model, ['old' => $model->getAttributes()]);
    }

    public static function restored(Model $model): void
    {
        self::record('restored', $model, ['new' => $model->getAttributes()]);
    }

    private static function labelFor(array $attributes): ?string
    {
        foreach (['name', 'title', 'student_id', 'email', 'category', 'subject_name'] as $key) {
            if (isset($attributes[$key]) && is_scalar($attributes[$key]) && trim((string) $attributes[$key]) !== '') {
                return mb_substr((string) $attributes[$key], 0, 255);
            }
        }

        return null;
    }

    private static function safeChanges(array $changes): array
    {
        foreach (['old', 'new'] as $side) {
            if (! isset($changes[$side]) || ! is_array($changes[$side])) {
                continue;
            }
            foreach (array_keys($changes[$side]) as $key) {
                $normalized = strtolower((string) $key);
                foreach (self::SENSITIVE_KEYS as $sensitiveKey) {
                    if (str_contains($normalized, $sensitiveKey)) {
                        unset($changes[$side][$key]);
                        continue 2;
                    }
                }
                $changes[$side][$key] = self::normalize($changes[$side][$key]);
            }
        }

        return $changes;
    }

    private static function normalize(mixed $value): mixed
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format(DATE_ATOM);
        }
        if (is_scalar($value) || $value === null) {
            return $value;
        }

        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: null;
    }
}
