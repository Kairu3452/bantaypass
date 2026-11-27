<?php

namespace App\Services;

use App\Models\FaceTemplate;

/**
 * One-to-one face comparison. The live descriptor is compared only with the
 * one template linked to the visitor's own pass, never with a database.
 */
class FaceMatcher
{
    /**
     * @param  array<int, float>  $probe
     * @return array{distance: float, match: bool, threshold: float}
     */
    public function compare(FaceTemplate $template, array $probe): array
    {
        $enrolled = array_map('floatval', $template->descriptor);
        $probe = array_map('floatval', array_values($probe));

        $sum = 0.0;
        foreach ($enrolled as $i => $value) {
            $sum += ($value - ($probe[$i] ?? 0.0)) ** 2;
        }

        $distance = sqrt($sum);
        $threshold = (float) config('bantaypass.face_match_threshold');

        return ['distance' => round($distance, 4), 'match' => $distance < $threshold, 'threshold' => $threshold];
    }
}
