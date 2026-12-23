<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    protected $fillable = ['student_id', 'class_id', 'academic_year_id', 'date', 'status'];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
