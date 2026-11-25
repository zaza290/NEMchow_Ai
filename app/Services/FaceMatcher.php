<?php

namespace App\Services;

/**
 * Small helper for comparing two face-api.js descriptors.
 *
 * face-api.js produces a 128-float embedding per face. Two embeddings belong
 * to the same person when their Euclidean distance is below a threshold
 * (config('face.match_threshold'), default 0.5).
 */
class FaceMatcher
{
    /**
     * Euclidean distance between two equal-length numeric vectors.
     */
    public static function distance(array $a, array $b): float
    {
        $count = min(count($a), count($b));
        $sum = 0.0;

        for ($i = 0; $i < $count; $i++) {
            $diff = (float) $a[$i] - (float) $b[$i];
            $sum += $diff * $diff;
        }

        return sqrt($sum);
    }

    /**
     * Whether two descriptors are considered the same face.
     */
    public static function matches(array $a, array $b, ?float $threshold = null): bool
    {
        $threshold ??= (float) config('face.match_threshold', 0.5);

        return count($a) === count($b) && self::distance($a, $b) <= $threshold;
    }
}
