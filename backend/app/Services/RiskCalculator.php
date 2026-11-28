<?php

namespace App\Services;

use App\Models\EngagementRiskSetting;

class RiskCalculator
{
    public function score(int $likelihood, int $impact): int
    {
        $likelihood = max(1, min(5, $likelihood));
        $impact = max(1, min(5, $impact));

        return $likelihood * $impact;
    }

    public function classify(int $score, ?EngagementRiskSetting $settings = null): string
    {
        $lowMax = $settings?->low_max ?? 4;
        $moderateMax = $settings?->moderate_max ?? 9;
        $highMax = $settings?->high_max ?? 16;

        return match (true) {
            $score <= $lowMax => 'low',
            $score <= $moderateMax => 'moderate',
            $score <= $highMax => 'high',
            default => 'critical',
        };
    }
}
