<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Exam extends Model { protected $fillable=['academic_year_id','name','start_date','end_date','status']; public function academicYear(){ return $this->belongsTo(AcademicYear::class); } }
