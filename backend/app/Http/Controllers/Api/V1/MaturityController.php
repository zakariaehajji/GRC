<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\Concerns\ResolvesEngagement;
use App\Http\Controllers\Controller;
use App\Models\MaturityAssessment;
use App\Models\MaturityDomain;
use App\Models\MaturityModel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MaturityController extends Controller
{
    use ResolvesEngagement;

    public function show(Request $request, string $engagement): JsonResponse
    {
        $eng = $this->engagement($request, $engagement);
        $model = MaturityModel::query()->with('domains')->where('code', 'grc-5level')->firstOrFail();

        $assessments = MaturityAssessment::query()
            ->where('engagement_id', $eng->id)
            ->get()
            ->keyBy('maturity_domain_id');

        $domains = $model->domains->map(function (MaturityDomain $domain) use ($assessments) {
            $row = $assessments->get($domain->id);

            return [
                'domain_id' => $domain->id,
                'name' => $domain->name,
                'code' => $domain->code,
                'current_level' => $row?->current_level ?? 0,
                'target_level' => $row?->target_level ?? 3,
                'notes' => $row?->notes,
                'assessment_id' => $row?->id,
            ];
        });

        $overall = $domains->avg('current_level');

        return response()->json([
            'data' => [
                'model' => $model,
                'domains' => $domains,
                'overall_score' => round($overall ?? 0, 2),
                'note' => 'Maturity is not equivalent to ISO compliance.',
            ],
        ]);
    }

    public function upsert(Request $request, string $engagement): JsonResponse
    {
        $eng = $this->engagement($request, $engagement);
        $this->ensureManage($eng);

        $data = $request->validate([
            'maturity_domain_id' => ['required', 'uuid', 'exists:maturity_domains,id'],
            'current_level' => ['required', 'integer', 'min:0', 'max:5'],
            'target_level' => ['nullable', 'integer', 'min:0', 'max:5'],
            'notes' => ['nullable', 'string'],
        ]);

        $domain = MaturityDomain::query()->findOrFail($data['maturity_domain_id']);

        $assessment = MaturityAssessment::query()->updateOrCreate(
            [
                'engagement_id' => $eng->id,
                'maturity_domain_id' => $domain->id,
            ],
            [
                'client_id' => $eng->client_id,
                'maturity_model_id' => $domain->maturity_model_id,
                'current_level' => $data['current_level'],
                'target_level' => $data['target_level'] ?? 3,
                'notes' => $data['notes'] ?? null,
                'assessed_by' => $request->user()->id,
                'assessment_date' => now()->toDateString(),
            ]
        );

        return response()->json(['data' => $assessment]);
    }
}
