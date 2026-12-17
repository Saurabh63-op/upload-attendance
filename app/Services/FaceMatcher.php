<?php

namespace App\Services;

use App\Models\FaceTemplate;

class FaceMatcher
{
    /** Scale a vector to unit length so a dot product equals cosine similarity. */
    public static function normalise(array $v): array
    {
        $v = array_map('floatval', array_values($v));
        $norm = sqrt(array_sum(array_map(fn ($x) => $x * $x, $v)));

        return $norm > 0 ? array_map(fn ($x) => $x / $norm, $v) : $v;
    }

    public static function similarity(array $a, array $b): float
    {
        if (count($a) !== count($b) || !$a) {
            return 0.0;
        }
        $dot = 0.0;
        foreach ($a as $i => $x) {
            $dot += $x * $b[$i];
        }

        return $dot;
    }

    /** Best similarity of a live embedding against one employee's enrolled templates. */
    public static function bestScore(int $employeeId, array $live): float
    {
        $live = self::normalise($live);
        $best = 0.0;
        foreach (FaceTemplate::where('employee_id', $employeeId)->get() as $t) {
            $best = max($best, self::similarity($live, self::normalise($t->embedding)));
        }

        return $best;
    }
}
