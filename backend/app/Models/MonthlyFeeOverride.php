<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MonthlyFeeOverride extends Model
{
    protected $fillable = ['fee_structure_id', 'month', 'monthly_tuition'];

    protected $casts = ['month' => 'integer', 'monthly_tuition' => 'decimal:2'];

    public function feeStructure()
    {
        return $this->belongsTo(FeeStructure::class);
    }
}
