<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FeeStructure extends Model
{
    protected $fillable = ['academic_year_id', 'class_id', 'admission_fee', 'monthly_tuition', 'exam_fee', 'other_fee'];

    public function schoolClass()
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function monthlyOverrides()
    {
        return $this->hasMany(MonthlyFeeOverride::class)->orderBy('month');
    }
}
