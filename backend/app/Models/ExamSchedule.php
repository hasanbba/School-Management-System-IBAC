<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExamSchedule extends Model
{
    protected $fillable = ['exam_id', 'class_id', 'section_id', 'subject_id', 'exam_date', 'start_time', 'end_time', 'room', 'instructions'];

    protected $casts = ['exam_date' => 'date:Y-m-d'];

    public function exam() { return $this->belongsTo(Exam::class); }
    public function schoolClass() { return $this->belongsTo(SchoolClass::class, 'class_id'); }
    public function section() { return $this->belongsTo(Section::class); }
    public function subject() { return $this->belongsTo(Subject::class); }
}
