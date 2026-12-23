<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SchoolSetting extends Model
{
    protected $fillable = ['school_name', 'tagline', 'address', 'phone', 'email', 'about', 'principal_name', 'principal_designation', 'principal_message', 'logo', 'section_enabled', 'grading_scale', 'theme', 'established_year', 'school_code', 'website_url', 'facebook_url', 'office_hours', 'footer_text'];

    protected $casts = ['section_enabled' => 'boolean', 'grading_scale' => 'array', 'theme' => 'array'];

    /**
     * The school's single settings row, created on first use. Not keyed on id = 1:
     * auto-increment ids do not restart after a row is deleted or on a shared database.
     */
    public static function current(): self
    {
        return static::query()->orderBy('id')->first() ?? static::query()->create([]);
    }
}
