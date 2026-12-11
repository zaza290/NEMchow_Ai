<?php

namespace App\Services;

/**
 * Compares face-api.js descriptors safely.
 */
class FaceMatcher
{
    /**
     * Check that a descriptor contains exactly the expected number
     * of finite numeric values.
     */
    public static function isValidDescriptor(
        array $descriptor,
        ?int $expectedLength = null
    ): bool {
        $expectedLength ??= (int) config('face.descriptor_length', 128);

        if ($expectedLength < 1 || count($descriptor) !== $expectedLength) {
            return false;
        }

        foreach ($descriptor as $value) {
            if (! is_numeric($value)) {
                return false;
            }

            if (! is_finite((float) $value)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Euclidean distance between two equal-length numeric vectors.
     */
    public static function distance(array $a, array $b): float
    {
        if (
            count($a) !== count($b)
            || $a === []
            || ! self::isValidDescriptor($a, count($a))
            || ! self::isValidDescriptor($b, count($b))
        ) {
            return INF;
        }

        $sum = 0.0;

        foreach ($a as $index => $value) {
            $diff = (float) $value - (float) $b[$index];
            $sum += $diff * $diff;
        }

        return sqrt($sum);
    }

    /**
     * Whether two descriptors are considered the same face.
     */
    public static function matches(
        array $a,
        array $b,
        ?float $threshold = null
    ): bool {
        $threshold ??= (float) config('face.match_threshold', 0.5);

        if (! is_finite($threshold) || $threshold <= 0) {
            return false;
        }

        if (
            ! self::isValidDescriptor($a)
            || ! self::isValidDescriptor($b)
        ) {
            return false;
        }

        return self::distance($a, $b) <= $threshold;
    }
}
