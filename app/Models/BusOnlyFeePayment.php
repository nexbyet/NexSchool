<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BusOnlyFeePayment extends Model
{
    protected $fillable = [
        'bus_only_student_id', 'bus_only_student_fee_id', 'academic_year_id',
        'semester', 'fee_component', 'receipt_number', 'amount',
        'payment_date', 'payment_method', 'reference_number', 'notes', 'received_by',
    ];

    protected function casts(): array
    {
        return [
            'payment_date' => 'date',
        ];
    }

    public function getComponentLabelAttribute(): string
    {
        $component = $this->fee_component ?: ((int) $this->semester === 2 ? 'sem2' : 'sem1');

        return match ($component) {
            'sem2' => 'સત્ર 2',
            'carry_forward' => 'કેરી ફોરવર્ડ',
            default => 'સત્ર 1',
        };
    }

    public function student()
    {
        return $this->belongsTo(BusOnlyStudent::class, 'bus_only_student_id');
    }

    public function studentFee()
    {
        return $this->belongsTo(BusOnlyStudentFee::class, 'bus_only_student_fee_id');
    }

    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function receiver()
    {
        return $this->belongsTo(User::class, 'received_by');
    }
}
