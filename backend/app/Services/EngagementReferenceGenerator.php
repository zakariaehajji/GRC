<?php

namespace App\Services;

use App\Models\Engagement;
use Illuminate\Support\Facades\DB;

class EngagementReferenceGenerator
{
    public function generate(?int $year = null): string
    {
        $year ??= (int) now()->format('Y');

        return DB::transaction(function () use ($year) {
            $prefix = sprintf('ENG-%d-', $year);

            $latest = Engagement::withTrashed()
                ->where('reference', 'like', $prefix.'%')
                ->orderByDesc('reference')
                ->lockForUpdate()
                ->value('reference');

            $next = 1;
            if ($latest && preg_match('/ENG-\d+-(\d+)$/', $latest, $matches)) {
                $next = ((int) $matches[1]) + 1;
            }

            return sprintf('%s%04d', $prefix, $next);
        });
    }
}
