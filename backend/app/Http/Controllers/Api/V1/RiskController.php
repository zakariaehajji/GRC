<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\Concerns\ResolvesEngagement;
use App\Http\Controllers\Controller;
use App\Models\EngagementRiskSetting;
use App\Models\Risk;
use App\Models\RiskAcceptance;
use App\Models\RiskAssessment;
use App\Models\RiskTreatment;
use App\Services\RiskCalculator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class RiskController extends Controller
{
    use ResolvesEngagement;

    public function __construct(private readonly RiskCalculator $calculator)
    {
    }

    public function index(Request $request, string $engagement): JsonResponse
    {
        $eng = $this->engagement($request, $engagement);
        $settings = EngagementRiskSetting::query()->firstOrCreate(
            ['engagement_id' => $eng->id],
            [
                'client_id' => $eng->client_id,
                'low_max' => 4,
                'moderate_max' => 9,
                'high_max' => 16,
            ]
        );

        $risks = Risk::query()
            ->where('engagement_id', $eng->id)
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->latest()
            ->get()
            ->map(function (Risk $risk) use ($settings) {
                $arr = $risk->toArray();
                $arr['classification'] = $this->calculator->classify((int) $risk->inherent_score, $settings);
                $arr['residual_classification'] = $risk->residual_score
                    ? $this->calculator->classify((int) $risk->residual_score, $settings)
                    : null;

                return $arr;
            });

        $distribution = [
            'low' => 0, 'moderate' => 0, 'high' => 0, 'critical' => 0,
        ];
        foreach ($risks as $risk) {
            $distribution[$risk['classification']]++;
        }

        return response()->json([
            'data' => [
                'risks' => $risks,
                'settings' => $settings,
                'distribution' => $distribution,
                'heatmap' => $this->heatmapMatrix($eng->id),
            ],
        ]);
    }

    public function store(Request $request, string $engagement): JsonResponse
    {
        $eng = $this->engagement($request, $engagement);
        $this->ensureManage($eng);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'business_process' => ['nullable', 'string', 'max:255'],
            'consequences' => ['nullable', 'string'],
            'existing_controls' => ['nullable', 'string'],
            'likelihood' => ['required', 'integer', 'min:1', 'max:5'],
            'impact' => ['required', 'integer', 'min:1', 'max:5'],
            'risk_owner' => ['nullable', 'string', 'max:255'],
            'risk_category' => ['nullable', 'string', 'max:120'],
            'treatment_strategy' => ['nullable', 'string', 'in:mitigate,avoid,transfer,accept'],
            'treatment_actions' => ['nullable', 'string'],
            'residual_likelihood' => ['nullable', 'integer', 'min:1', 'max:5'],
            'residual_impact' => ['nullable', 'integer', 'min:1', 'max:5'],
        ]);

        $inherent = $this->calculator->score((int) $data['likelihood'], (int) $data['impact']);
        $residual = null;
        if (! empty($data['residual_likelihood']) && ! empty($data['residual_impact'])) {
            $residual = $this->calculator->score((int) $data['residual_likelihood'], (int) $data['residual_impact']);
        }

        $risk = Risk::query()->create([
            ...$data,
            'client_id' => $eng->client_id,
            'engagement_id' => $eng->id,
            'reference' => 'RSK-'.Str::upper(Str::random(5)),
            'inherent_score' => $inherent,
            'residual_score' => $residual,
            'status' => 'open',
            'acceptance_status' => 'pending',
        ]);

        RiskAssessment::query()->create([
            'risk_id' => $risk->id,
            'client_id' => $eng->client_id,
            'engagement_id' => $eng->id,
            'likelihood' => $data['likelihood'],
            'impact' => $data['impact'],
            'score' => $inherent,
            'score_type' => 'inherent',
            'assessed_by' => $request->user()->id,
            'assessed_at' => now(),
        ]);

        return response()->json(['data' => $risk], 201);
    }

    public function update(Request $request, string $engagement, string $risk): JsonResponse
    {
        $eng = $this->engagement($request, $engagement);
        $this->ensureManage($eng);
        $item = Risk::query()->where('engagement_id', $eng->id)->findOrFail($risk);

        $data = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'business_process' => ['nullable', 'string', 'max:255'],
            'consequences' => ['nullable', 'string'],
            'existing_controls' => ['nullable', 'string'],
            'likelihood' => ['sometimes', 'integer', 'min:1', 'max:5'],
            'impact' => ['sometimes', 'integer', 'min:1', 'max:5'],
            'risk_owner' => ['nullable', 'string', 'max:255'],
            'risk_category' => ['nullable', 'string', 'max:120'],
            'treatment_strategy' => ['nullable', 'string', 'in:mitigate,avoid,transfer,accept'],
            'treatment_actions' => ['nullable', 'string'],
            'residual_likelihood' => ['nullable', 'integer', 'min:1', 'max:5'],
            'residual_impact' => ['nullable', 'integer', 'min:1', 'max:5'],
            'status' => ['nullable', 'string', 'max:50'],
            'acceptance_status' => ['nullable', 'string', 'max:50'],
        ]);

        if (isset($data['likelihood'], $data['impact'])) {
            $data['inherent_score'] = $this->calculator->score((int) $data['likelihood'], (int) $data['impact']);
        }
        if (isset($data['residual_likelihood'], $data['residual_impact'])) {
            $data['residual_score'] = $this->calculator->score((int) $data['residual_likelihood'], (int) $data['residual_impact']);
        }

        $item->update($data);

        return response()->json(['data' => $item->fresh()]);
    }

    public function storeTreatment(Request $request, string $engagement, string $risk): JsonResponse
    {
        $eng = $this->engagement($request, $engagement);
        $this->ensureManage($eng);
        $item = Risk::query()->where('engagement_id', $eng->id)->findOrFail($risk);

        $data = $request->validate([
            'strategy' => ['required', 'string', 'in:mitigate,avoid,transfer,accept'],
            'plan' => ['nullable', 'string'],
            'owner' => ['nullable', 'string', 'max:255'],
            'due_date' => ['nullable', 'date'],
            'status' => ['nullable', 'string', 'max:50'],
            'progress_percent' => ['nullable', 'integer', 'min:0', 'max:100'],
        ]);

        $treatment = RiskTreatment::query()->create([
            ...$data,
            'risk_id' => $item->id,
            'client_id' => $eng->client_id,
            'engagement_id' => $eng->id,
            'status' => $data['status'] ?? 'planned',
        ]);

        $item->update(['treatment_strategy' => $data['strategy']]);

        return response()->json(['data' => $treatment], 201);
    }

    public function accept(Request $request, string $engagement, string $risk): JsonResponse
    {
        $eng = $this->engagement($request, $engagement);
        $this->ensureManage($eng);
        $item = Risk::query()->where('engagement_id', $eng->id)->findOrFail($risk);

        $data = $request->validate([
            'accepted_by_name' => ['required', 'string', 'max:255'],
            'rationale' => ['required', 'string'],
            'review_date' => ['nullable', 'date'],
        ]);

        $acceptance = RiskAcceptance::query()->create([
            ...$data,
            'risk_id' => $item->id,
            'client_id' => $eng->client_id,
            'engagement_id' => $eng->id,
            'accepted_on' => now()->toDateString(),
            'status' => 'accepted',
        ]);

        $item->update([
            'acceptance_status' => 'accepted',
            'treatment_strategy' => 'accept',
        ]);

        return response()->json(['data' => $acceptance], 201);
    }

    private function heatmapMatrix(string $engagementId): array
    {
        $matrix = [];
        for ($l = 1; $l <= 5; $l++) {
            for ($i = 1; $i <= 5; $i++) {
                $matrix["{$l}-{$i}"] = 0;
            }
        }

        Risk::query()->where('engagement_id', $engagementId)->get()->each(function (Risk $risk) use (&$matrix) {
            $key = "{$risk->likelihood}-{$risk->impact}";
            $matrix[$key] = ($matrix[$key] ?? 0) + 1;
        });

        return $matrix;
    }
}
