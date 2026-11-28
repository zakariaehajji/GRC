<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\Concerns\ResolvesEngagement;
use App\Http\Controllers\Controller;
use App\Models\Control;
use App\Models\ControlAssessment;
use App\Models\FrameworkVersion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ComplianceController extends Controller
{
    use ResolvesEngagement;

    public function index(Request $request, string $engagement): JsonResponse
    {
        $eng = $this->engagement($request, $engagement);

        $assessments = ControlAssessment::query()
            ->with('control')
            ->where('engagement_id', $eng->id)
            ->when($request->filled('status'), fn ($q) => $q->where('implementation_status', $request->string('status')))
            ->orderBy('created_at')
            ->get();

        $total = $assessments->count();
        $implemented = $assessments->whereIn('implementation_status', [
            'fully_implemented', 'largely_implemented', 'partially_implemented',
        ])->count();
        $fully = $assessments->where('implementation_status', 'fully_implemented')->count();
        $avg = $total > 0 ? round($assessments->avg('implementation_percentage'), 1) : 0;

        return response()->json([
            'data' => [
                'assessments' => $assessments,
                'summary' => [
                    'total' => $total,
                    'assessed' => $assessments->where('implementation_status', '!=', 'not_assessed')->count(),
                    'fully_implemented' => $fully,
                    'in_progress_like' => $implemented,
                    'average_implementation_percentage' => $avg,
                    'compliance_score_note' => 'Implementation percentage is not a legal/certification compliance claim.',
                ],
            ],
        ]);
    }

    public function initialize(Request $request, string $engagement): JsonResponse
    {
        $eng = $this->engagement($request, $engagement);
        $this->ensureManage($eng);

        $data = $request->validate([
            'framework_version_id' => ['required', 'uuid', 'exists:framework_versions,id'],
        ]);

        $controls = Control::query()->where('framework_version_id', $data['framework_version_id'])->get();
        $created = 0;

        DB::transaction(function () use ($controls, $eng, &$created) {
            foreach ($controls as $control) {
                $row = ControlAssessment::query()->firstOrCreate(
                    [
                        'engagement_id' => $eng->id,
                        'control_id' => $control->id,
                    ],
                    [
                        'client_id' => $eng->client_id,
                        'is_applicable' => true,
                        'implementation_status' => 'not_assessed',
                        'implementation_percentage' => 0,
                    ]
                );
                if ($row->wasRecentlyCreated) {
                    $created++;
                }
            }
        });

        return response()->json(['message' => "Initialized {$created} control assessments.", 'created' => $created]);
    }

    public function update(Request $request, string $engagement, string $assessment): JsonResponse
    {
        $eng = $this->engagement($request, $engagement);
        $this->ensureManage($eng);

        $item = ControlAssessment::query()->where('engagement_id', $eng->id)->findOrFail($assessment);

        $data = $request->validate([
            'is_applicable' => ['nullable', 'boolean'],
            'implementation_status' => ['required', 'string', 'in:not_implemented,partially_implemented,largely_implemented,fully_implemented,not_applicable,not_assessed'],
            'implementation_percentage' => ['nullable', 'integer', 'min:0', 'max:100'],
            'assessment_notes' => ['nullable', 'string'],
            'gap_description' => ['nullable', 'string'],
            'validation_status' => ['nullable', 'string', 'max:50'],
        ]);

        $item->update([
            ...$data,
            'assessor_id' => $request->user()->id,
            'assessment_date' => now()->toDateString(),
        ]);

        return response()->json(['data' => $item->fresh('control')]);
    }

    public function heatmap(Request $request, string $engagement): JsonResponse
    {
        $eng = $this->engagement($request, $engagement);
        $rows = ControlAssessment::query()
            ->select('implementation_status', DB::raw('count(*) as total'))
            ->where('engagement_id', $eng->id)
            ->groupBy('implementation_status')
            ->get();

        return response()->json(['data' => $rows]);
    }
}
