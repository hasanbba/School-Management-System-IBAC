<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class AdmissionEnquiry extends Model { protected $fillable=['student_name','guardian_name','phone','class','message','status']; }
