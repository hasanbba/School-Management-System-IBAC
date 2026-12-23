<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class SchoolSetting extends Model { protected $fillable=['school_name','tagline','address','phone','email','about','principal_name','principal_designation','principal_message','logo','section_enabled','grading_scale']; protected $casts=['section_enabled'=>'boolean','grading_scale'=>'array']; }
