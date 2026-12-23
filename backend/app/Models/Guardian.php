<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Guardian extends Model {
    protected $fillable=['student_id','father_name','father_phone','mother_name','mother_phone','guardian_name','relation','guardian_phone','address','occupation','father_name_bangla','mother_name_bangla','father_name_english','mother_name_english','father_profession','father_office_address','mother_profession','mother_office_address','signature_date'];
}
