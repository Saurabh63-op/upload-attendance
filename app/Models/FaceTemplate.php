<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FaceTemplate extends Model
{
    protected $fillable = ['employee_id', 'embedding'];

    protected $casts = ['embedding' => 'array'];

    protected $hidden = ['embedding'];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
