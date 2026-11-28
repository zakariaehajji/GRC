<?php

namespace App\Http\Controllers\Api\V1\Concerns;

use App\Models\Engagement;
use Illuminate\Http\Request;

trait ResolvesEngagement
{
    protected function engagement(Request $request, string $engagementId): Engagement
    {
        $engagement = Engagement::query()->findOrFail($engagementId);
        $this->authorize('view', $engagement);

        return $engagement;
    }

    protected function ensureManage(Engagement $engagement): void
    {
        $this->authorize('update', $engagement);
    }
}
