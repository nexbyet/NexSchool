<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BusOnlyStudentFee extends Model
{
    protected $fillable = [
        'bus_only_student_id', 'academic_year_id',
        'fee_sem1', 'fee_sem2', 'carry_forward_amount', 'note',
    ];

    public function student()
    {
        return $this->belongsTo(BusOnlyStudent::class, 'bus_only_student_id');
    }

    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function payments()
    {
        return $this->hasMany(BusOnlyFeePayment::class, 'bus_only_student_fee_id');
    }

    public function getTotalFeeAttribute(): float
    {
        return (float) $this->fee_sem1 + (float) $this->fee_sem2 + (float) $this->carry_forward_amount;
    }

    public function getPaidAmountAttribute(): float
    {
        return (float) $this->payments()->sum('amount');
    }

    public function getDueAmountAttribute(): float
    {
        return max(0, $this->total_fee - $this->paid_amount);
    }
}
