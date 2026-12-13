<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceAudit extends Model
{
    protected $fillable = ['attendance_id', 'employee_id', 'duty_date', 'user_id', 'action', 'changes'];

    protected $casts = ['duty_date' => 'date', 'changes' => 'array'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public static function record(string $action, Attendance $a, array $changes = []): void
    {
        static::create([
            'attendance_id' => $a->id,
            'employee_id'   => $a->employee_id,
            'duty_date'     => $a->duty_date,
            'user_id'       => auth()->id(),
            'action'        => $action,
            'changes'       => $changes ?: null,
        ]);
    }
}
