<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\Concerns\ResolvesEngagement;
use App\Http\Controllers\Controller;
use App\Models\Assessment;
use App\Models\Questionnaire;
use App\Models\QuestionnaireVersion;
use App\Models\Question;
use App\Models\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class QuestionnaireController extends Controller
{
    use ResolvesEngagement;

    public function templates(): JsonResponse
    {
        $templates = Questionnaire::query()
            ->with(['versions' => fn ($q) => $q->where('is_active', true)])
            ->where('is_template', true)
            ->orderBy('category')
            ->get();

        return response()->json(['data' => $templates]);
    }

    public function showTemplate(string $questionnaire): JsonResponse
    {
        $item = Questionnaire::query()
            ->with(['versions.sections.questions.options'])
            ->findOrFail($questionnaire);

        return response()->json(['data' => $item]);
    }

    public function startAssessment(Request $request, string $engagement): JsonResponse
    {
        $eng = $this->engagement($request, $engagement);
        $this->ensureManage($eng);

        $data = $request->validate([
            'questionnaire_id' => ['required', 'uuid', 'exists:questionnaires,id'],
            'title' => ['nullable', 'string', 'max:255'],
        ]);

        $version = QuestionnaireVersion::query()
            ->where('questionnaire_id', $data['questionnaire_id'])
            ->where('is_active', true)
            ->latest()
            ->firstOrFail();

        $questionnaire = Questionnaire::query()->findOrFail($data['questionnaire_id']);

        $assessment = Assessment::query()->create([
            'client_id' => $eng->client_id,
            'engagement_id' => $eng->id,
            'questionnaire_version_id' => $version->id,
            'title' => $data['title'] ?? $questionnaire->name,
            'assessment_type' => $questionnaire->category,
            'status' => 'in_progress',
            'assessor_id' => $request->user()->id,
            'started_at' => now(),
        ]);

        return response()->json(['data' => $assessment->load('questionnaireVersion')], 201);
    }

    public function assessments(Request $request, string $engagement): JsonResponse
    {
        $eng = $this->engagement($request, $engagement);

        $items = Assessment::query()
            ->with('questionnaireVersion.questionnaire')
            ->where('engagement_id', $eng->id)
            ->latest()
            ->get();

        return response()->json(['data' => $items]);
    }

    public function showAssessment(Request $request, string $engagement, string $assessment): JsonResponse
    {
        $eng = $this->engagement($request, $engagement);

        $item = Assessment::query()
            ->with([
                'questionnaireVersion.sections.questions.options',
                'responses',
            ])
            ->where('engagement_id', $eng->id)
            ->findOrFail($assessment);

        return response()->json(['data' => $item]);
    }

    public function saveResponse(Request $request, string $engagement, string $assessment): JsonResponse
    {
        $eng = $this->engagement($request, $engagement);
        $this->ensureManage($eng);

        $item = Assessment::query()->where('engagement_id', $eng->id)->findOrFail($assessment);

        $data = $request->validate([
            'question_id' => ['required', 'uuid', 'exists:questions,id'],
            'answer_status' => ['required', 'string', 'in:yes,no,partially,not_applicable,unknown,not_assessed'],
            'answer_value' => ['nullable', 'string'],
            'explanation' => ['nullable', 'string'],
            'interview_source' => ['nullable', 'string', 'max:255'],
            'confidence_level' => ['nullable', 'string', 'max:50'],
            'validation_status' => ['nullable', 'string', 'max:50'],
        ]);

        $response = Response::query()->updateOrCreate(
            [
                'assessment_id' => $item->id,
                'question_id' => $data['question_id'],
            ],
            [
                ...$data,
                'client_id' => $eng->client_id,
                'engagement_id' => $eng->id,
                'assessor_id' => $request->user()->id,
                'assessment_date' => now()->toDateString(),
            ]
        );

        return response()->json(['data' => $response]);
    }

    public function completeAssessment(Request $request, string $engagement, string $assessment): JsonResponse
    {
        $eng = $this->engagement($request, $engagement);
        $this->ensureManage($eng);

        $item = Assessment::query()->where('engagement_id', $eng->id)->findOrFail($assessment);
        $item->update(['status' => 'completed', 'completed_at' => now()]);

        return response()->json(['data' => $item->fresh()]);
    }
}
