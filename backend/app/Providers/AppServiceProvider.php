<?php

namespace App\Providers;

use App\Models\ActivityLog;
use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        ResetPassword::createUrlUsing(fn (User $user, string $token): string => rtrim((string) config('app.url'), '/').'/reset-password?token='.$token.'&email='.urlencode($user->getEmailForPasswordReset()));

        Gate::define('view-routines', fn (User $user): bool => $user->can('manage-routine') || $user->can('view-routine'));

        foreach (['created', 'updated', 'deleted', 'restored'] as $eventName) {
            Event::listen("eloquent.{$eventName}: *", function (string $event, array $models) use ($eventName): void {
                $model = $models[0] ?? null;
                if (! $model instanceof Model || ! self::isTrackable($model)) {
                    return;
                }
                switch ($eventName) {
                    case 'created': ActivityLogger::created($model);
                        break;
                    case 'updated': ActivityLogger::updated($model);
                        break;
                    case 'deleted': ActivityLogger::deleted($model);
                        break;
                    case 'restored': ActivityLogger::restored($model);
                        break;
                }
            });
        }
    }

    private static function isTrackable(Model $model): bool
    {
        return str_starts_with($model::class, 'App\\Models\\') && ! ($model instanceof ActivityLog);
    }
}
