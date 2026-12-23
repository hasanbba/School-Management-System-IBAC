<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AcademicYear extends Model
{
    protected $fillable = ['name', 'start_date', 'end_date', 'is_current'];

    protected $casts = ['is_current' => 'boolean'];

    /**
     * Only one academic year can be the current one: marking a year as current
     * switches the flag off on every other year.
     */
    protected static function booted(): void
    {
        static::saved(function (AcademicYear $year): void {
            if (! $year->is_current) {
                return;
            }

            static::query()
                ->whereKeyNot($year->getKey())
                ->where('is_current', true)
                ->get()
                ->each(fn (AcademicYear $other) => $other->update(['is_current' => false]));
        });
    }
}
