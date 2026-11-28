<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ActionItem;
use App\Models\Assessment;
use App\Models\Asset;
use App\Models\Client;
use App\Models\Engagement;
use App\Models\Finding;
use App\Models\MaturityAssessment;
use App\Models\Risk;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function overview(Request $request): JsonResponse
    {
        abort_unless($request->user()->hasPermission('dashboard.view'), 403);

        $criticalRisks = Risk::query()->where('inherent_score', '>=', 17)->count();
        $maturityAvg = MaturityAssessment::query()->avg('current_level');

        return response()->json([
            'data' => [
                'kpis' => [
                    'total_clients' => Client::query()->count(),
                    'active_clients' => Client::query()->where('status', 'active')->count(),
                    'active_engagements' => Engagement::query()
                        ->whereIn('status', ['planning', 'in_progress', 'under_review', 'awaiting_client_validation'])
                        ->count(),
                    'completed_engagements' => Engagement::query()->where('status', 'completed')->count(),
                    'draft_engagements' => Engagement::query()->where('status', 'draft')->count(),
                    'assessments_completed' => Assessment::query()->where('status', 'completed')->count(),
                    'total_assets' => Asset::query()->count(),
                    'identified_risks' => Risk::query()->count(),
                    'critical_risks' => $criticalRisks,
                    'open_findings' => Finding::query()->where('status', 'open')->count(),
                    'overdue_actions' => ActionItem::query()
                        ->whereNotNull('due_date')
                        ->whereDate('due_date', '<', now())
                        ->whereNotIn('status', ['completed', 'rejected'])
                        ->count(),
                    'maturity_score' => round((float) ($maturityAvg ?? 0), 2),
                ],
                'recent_engagements' => Engagement::query()
                    ->with('client:id,company_name')
                    ->latest()
                    ->limit(5)
                    ->get(['id', 'client_id', 'reference', 'title', 'status', 'engagement_type', 'created_at']),
                'recent_clients' => Client::query()
                    ->latest()
                    ->limit(5)
                    ->get(['id', 'company_name', 'industry', 'status', 'city', 'country', 'created_at']),
                'findings_by_severity' => Finding::query()
                    ->selectRaw('severity, count(*) as total')
                    ->groupBy('severity')
                    ->pluck('total', 'severity'),
                'actions_by_status' => ActionItem::query()
                    ->selectRaw('status, count(*) as total')
                    ->groupBy('status')
                    ->pluck('total', 'status'),
                'risk_distribution' => [
                    'low' => Risk::query()->whereBetween('inherent_score', [1, 4])->count(),
                    'moderate' => Risk::query()->whereBetween('inherent_score', [5, 9])->count(),
                    'high' => Risk::query()->whereBetween('inherent_score', [10, 16])->count(),
                    'critical' => Risk::query()->where('inherent_score', '>=', 17)->count(),
                ],
            ],
        ]);
    }
}
