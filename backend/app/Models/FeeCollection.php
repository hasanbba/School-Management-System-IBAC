<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FeeCollection extends Model
{
    protected $fillable = ['student_id', 'academic_year_id', 'month', 'year', 'tuition_fee', 'admission_fee', 'other_fee', 'total_amount', 'paid_amount', 'due_amount', 'receipt_no', 'payment_method', 'payment_date', 'received_by'];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }
}
