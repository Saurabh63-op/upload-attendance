<?php

namespace App\Support;

use Carbon\Carbon;
use DateTimeInterface;

class Fmt
{
    /**
     * Time of day for display, e.g. "6:00 PM".
     * Accepts a date object, "HH:MM[:SS]" string, or null (returns $empty).
     * Anything it cannot parse is returned unchanged.
     */
    public static function time(DateTimeInterface|string|null $value, string $empty = '—'): string
    {
        if ($value === null || $value === '') {
            return $empty;
        }

        if ($value instanceof DateTimeInterface) {
            return Carbon::instance($value)->format('g:i A');
        }

        if (preg_match('/^(\d{1,2}):(\d{2})(?::\d{2})?$/', trim($value), $m) && (int) $m[1] < 24 && (int) $m[2] < 60) {
            return Carbon::createFromTime((int) $m[1], (int) $m[2])->format('g:i A');
        }

        return $value;
    }
}
