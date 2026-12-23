<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Student extends Model
{
    use SoftDeletes;

    protected $fillable = ['student_id', 'name', 'name_bangla', 'gender', 'date_of_birth', 'birth_certificate_no', 'blood_group', 'religion', 'photo', 'admission_date', 'class_id', 'section_id', 'academic_year_id', 'roll_no', 'status', 'user_id', 'promoted_from_id', 'permanent_village', 'permanent_post_office', 'permanent_thana', 'permanent_district', 'current_house', 'current_road', 'current_ward', 'current_thana', 'current_district', 'previous_school', 'previous_class'];

    public function schoolClass()
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function section()
    {
        return $this->belongsTo(Section::class);
    }

    public function guardian()
    {
        return $this->hasOne(Guardian::class);
    }

    protected static function boot()
    {
        parent::boot();
        static::creating(function ($m) {
            if (empty($m->student_id)) {
                $m->student_id = date('Y').'-'.str_pad((static::withTrashed()->max('id') ?? 0) + 1, 4, '0', STR_PAD_LEFT);
            }
        });
    }
}
