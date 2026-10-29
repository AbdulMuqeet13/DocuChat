<?php

namespace App\Services\VectorStore;

final class VectorMath
{
    /**
     * Scale a vector to unit length so cosine similarity becomes a plain dot product.
     *
     * @param  list<float>  $vector
     * @return list<float>
     */
    public static function normalize(array $vector): array
    {
        $length = sqrt(array_sum(array_map(fn (float $value): float => $value * $value, $vector)));

        if ($length == 0.0) {
            return $vector;
        }

        return array_map(fn (float $value): float => $value / $length, $vector);
    }

    /**
     * @param  list<float>  $a
     * @param  list<float>  $b
     */
    public static function dot(array $a, array $b): float
    {
        $sum = 0.0;
        $length = min(count($a), count($b));

        for ($i = 0; $i < $length; $i++) {
            $sum += $a[$i] * $b[$i];
        }

        return $sum;
    }
}
