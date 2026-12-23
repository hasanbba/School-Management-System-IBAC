<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Teacher extends Model {
    protected $fillable=['name','email','phone','nid','address','qualification','designation','salary','photo','joining_date','status','user_id'];
}
