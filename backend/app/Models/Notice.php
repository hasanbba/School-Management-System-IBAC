<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Notice extends Model { protected $fillable=['title','body','publish_date','expiry_date','is_published','target']; }
