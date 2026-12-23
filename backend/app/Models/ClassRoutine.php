<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ClassRoutine extends Model {
    protected $fillable=['academic_year_id','class_id','section_id','subject_id','teacher_id','day_of_week','start_time','end_time','room_no'];
    public function schoolClass(){ return $this->belongsTo(SchoolClass::class,'class_id'); }
    public function subject(){ return $this->belongsTo(Subject::class); }
    public function teacher(){ return $this->belongsTo(Teacher::class); }
}
