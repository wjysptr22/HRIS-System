<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'employee_id', 'period_id', 'salary_rate_id', 'basic_salary', 'attendance_days',
    'absent_days', 'overtime_amount', 'allowance_amount', 'deduction_amount',
    'gross_salary', 'net_salary', 'status', 'processed_by', 'processed_at', 'paid_at', 'notes',
])]
class Payroll extends Model
{
    protected function casts(): array
    {
        return [
            'basic_salary' => 'decimal:2',
            'overtime_amount' => 'decimal:2',
            'allowance_amount' => 'decimal:2',
            'deduction_amount' => 'decimal:2',
            'gross_salary' => 'decimal:2',
            'net_salary' => 'decimal:2',
            'processed_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(PayrollPeriod::class, 'period_id');
    }

    public function salaryRate(): BelongsTo
    {
        return $this->belongsTo(SalaryRate::class);
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PayrollItem::class);
    }
}
