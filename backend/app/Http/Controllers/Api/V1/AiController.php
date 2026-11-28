<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AiJob;
use App\Models\AiReviewDecision;
use App\Models\AiSuggestion;
use App\Models\Engagement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class AiController extends Controller
{
    public function jobs(Request $request): JsonResponse
    {
        abort_unless($request->user()->hasPermission('engagements.view'), 403);

        return response()->json([
            'data' => AiJob::query()->latest()->limit(50)->get(),
        ]);
    }

    public function suggestions(Request $request): JsonResponse
    {
        abort_unless($request->user()->hasPermission('engagements.view'), 403);

        $query = AiSuggestion::query()->latest();
        if ($request->filled('engagement_id')) {
            $query->where('engagement_id', $request->string('engagement_id'));
        }

        return response()->json(['data' => $query->limit(100)->get()]);
    }

    public function requestSuggestion(Request $request): JsonResponse
    {
        abort_unless($request->user()->hasPermission('engagements.manage'), 403);

        $data = $request->validate([
            'engagement_id' => ['nullable', 'uuid', 'exists:engagements,id'],
            'job_type' => ['required', 'string', 'in:document_classification,gap_identification,risk_scenario,corrective_action,policy_draft,executive_summary,interview_summary'],
            'input' => ['required', 'array'],
        ]);

        $engagement = null;
        if (! empty($data['engagement_id'])) {
            $engagement = Engagement::query()->findOrFail($data['engagement_id']);
            $this->authorize('update', $engagement);
        }

        $job = AiJob::query()->create([
            'client_id' => $engagement?->client_id,
            'engagement_id' => $engagement?->id,
            'job_type' => $data['job_type'],
            'status' => 'running',
            'input_payload' => $data['input'],
            'requested_by' => $request->user()->id,
        ]);

        $output = $this->callAiService($data['job_type'], $data['input'])
            ?? $this->fallbackSuggestion($data['job_type'], $data['input']);

        $job->update([
            'status' => 'completed',
            'output_payload' => $output,
        ]);

        $suggestion = AiSuggestion::query()->create([
            'ai_job_id' => $job->id,
            'client_id' => $engagement?->client_id,
            'engagement_id' => $engagement?->id,
            'suggestion_type' => $data['job_type'],
            'description' => $output['description'],
            'source_references' => $output['source_references'] ?? [],
            'confidence' => $output['confidence'] ?? 0.4,
            'reasoning_summary' => $output['reasoning_summary'] ?? null,
            'suggested_action' => $output['suggested_action'] ?? null,
            'review_status' => 'pending',
        ]);

        return response()->json([
            'data' => [
                'job' => $job->fresh(),
                'suggestion' => $suggestion,
            ],
            'message' => 'AI suggestions require human review and never auto-create official findings.',
        ], 201);
    }

    public function review(Request $request, string $suggestion): JsonResponse
    {
        abort_unless($request->user()->hasPermission('engagements.manage'), 403);

        $item = AiSuggestion::query()->findOrFail($suggestion);
        $data = $request->validate([
            'decision' => ['required', 'string', 'in:accepted,rejected,modified'],
            'notes' => ['nullable', 'string'],
        ]);

        AiReviewDecision::query()->create([
            'ai_suggestion_id' => $item->id,
            'decision' => $data['decision'],
            'notes' => $data['notes'] ?? null,
            'reviewer_id' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        $item->update(['review_status' => $data['decision']]);

        return response()->json(['data' => $item->fresh()]);
    }

    private function callAiService(string $jobType, array $input): ?array
    {
        $url = config('services.ai.url');
        if (! $url) {
            return null;
        }

        try {
            $response = Http::timeout(30)
                ->withHeaders(['X-Internal-Token' => config('services.ai.token')])
                ->post(rtrim($url, '/').'/v1/assist', [
                    'job_type' => $jobType,
                    'input' => $input,
                ]);

            if (! $response->successful()) {
                return null;
            }

            return $response->json();
        } catch (\Throwable) {
            return null;
        }
    }

    private function fallbackSuggestion(string $jobType, array $input): array
    {
        return [
            'suggestion_type' => $jobType,
            'description' => 'Heuristic draft suggestion generated without an external LLM. Review carefully before use.',
            'source_references' => array_values(array_filter([
                $input['document_name'] ?? null,
                $input['control_reference'] ?? null,
                $input['topic'] ?? null,
            ])),
            'confidence' => 0.35,
            'reasoning_summary' => 'Fallback mode used because the AI microservice was unavailable or unconfigured. No evidence was invented.',
            'suggested_action' => 'Have the consultant validate against collected evidence before promoting to findings, risks, or policies.',
        ];
    }
}
