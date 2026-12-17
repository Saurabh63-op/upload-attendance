<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    protected $table = 'attendance';

    protected $fillable = [
        'employee_id', 'shift_id', 'duty_date', 'check_in', 'check_out',
        'status', 'total_hours', 'overtime_hours', 'is_late', 'is_early_exit', 'source',
        'check_in_photo', 'check_out_photo',
    ];

    // Never leave orphaned selfie files behind when a record is deleted.
    protected static function booted(): void
    {
        static::deleting(fn (self $a) => \App\Services\PunchPhoto::deleteFor($a));
    }

    protected $casts = [
        'duty_date' => 'date',
        'check_in' => 'datetime',
        'check_out' => 'datetime',
        'is_late' => 'boolean',
        'is_early_exit' => 'boolean',
        'total_hours' => 'decimal:2',
        'overtime_hours' => 'decimal:2',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }
}
