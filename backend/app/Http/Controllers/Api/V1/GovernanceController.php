<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\Concerns\ResolvesEngagement;
use App\Http\Controllers\Controller;
use App\Models\ActionItem;
use App\Models\Audit;
use App\Models\Finding;
use App\Models\Policy;
use App\Models\PolicyVersion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class GovernanceController extends Controller
{
    use ResolvesEngagement;

    public function policies(Request $request, string $engagement): JsonResponse
    {
        $eng = $this->engagement($request, $engagement);
        $items = Policy::query()->with('versions')->where('engagement_id', $eng->id)->latest()->get();

        return response()->json(['data' => $items]);
    }

    public function storePolicy(Request $request, string $engagement): JsonResponse
    {
        $eng = $this->engagement($request, $engagement);
        $this->ensureManage($eng);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:120'],
            'reference' => ['nullable', 'string', 'max:100'],
            'owner_name' => ['nullable', 'string', 'max:255'],
            'approval_authority' => ['nullable', 'string', 'max:255'],
            'content' => ['nullable', 'string'],
            'associated_frameworks' => ['nullable', 'array'],
        ]);

        $policy = Policy::query()->create([
            'client_id' => $eng->client_id,
            'engagement_id' => $eng->id,
            'title' => $data['title'],
            'category' => $data['category'],
            'reference' => $data['reference'] ?? 'POL-'.Str::upper(Str::random(5)),
            'owner_name' => $data['owner_name'] ?? null,
            'approval_authority' => $data['approval_authority'] ?? null,
            'status' => 'draft',
            'associated_frameworks' => $data['associated_frameworks'] ?? [],
        ]);

        PolicyVersion::query()->create([
            'policy_id' => $policy->id,
            'version' => '0.1',
            'content' => $data['content'] ?? '',
            'status' => 'draft',
            'created_by' => $request->user()->id,
        ]);

        return response()->json(['data' => $policy->load('versions')], 201);
    }

    public function audits(Request $request, string $engagement): JsonResponse
    {
        $eng = $this->engagement($request, $engagement);

        return response()->json([
            'data' => Audit::query()->where('engagement_id', $eng->id)->latest()->get(),
        ]);
    }

    public function storeAudit(Request $request, string $engagement): JsonResponse
    {
        $eng = $this->engagement($request, $engagement);
        $this->ensureManage($eng);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'objectives' => ['nullable', 'string'],
            'scope' => ['nullable', 'string'],
            'criteria' => ['nullable', 'string'],
            'planned_start' => ['nullable', 'date'],
            'planned_end' => ['nullable', 'date'],
        ]);

        $audit = Audit::query()->create([
            ...$data,
            'client_id' => $eng->client_id,
            'engagement_id' => $eng->id,
            'reference' => 'AUD-'.Str::upper(Str::random(5)),
            'status' => 'planned',
            'lead_auditor_id' => $request->user()->id,
        ]);

        return response()->json(['data' => $audit], 201);
    }

    public function findings(Request $request, string $engagement): JsonResponse
    {
        $eng = $this->engagement($request, $engagement);

        return response()->json([
            'data' => Finding::query()->where('engagement_id', $eng->id)->latest()->get(),
        ]);
    }

    public function storeFinding(Request $request, string $engagement): JsonResponse
    {
        $eng = $this->engagement($request, $engagement);
        $this->ensureManage($eng);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'finding_type' => ['required', 'string', 'in:non_conformity,observation,opportunity_for_improvement,security_weakness'],
            'description' => ['nullable', 'string'],
            'criteria' => ['nullable', 'string'],
            'condition' => ['nullable', 'string'],
            'cause' => ['nullable', 'string'],
            'consequence' => ['nullable', 'string'],
            'severity' => ['required', 'string', 'in:critical,high,medium,low,observation'],
            'recommendation' => ['nullable', 'string'],
            'responsible_department' => ['nullable', 'string', 'max:120'],
            'audit_id' => ['nullable', 'uuid', 'exists:audits,id'],
            'risk_id' => ['nullable', 'uuid', 'exists:risks,id'],
        ]);

        $finding = Finding::query()->create([
            ...$data,
            'client_id' => $eng->client_id,
            'engagement_id' => $eng->id,
            'reference' => 'FND-'.Str::upper(Str::random(5)),
            'status' => 'open',
        ]);

        return response()->json(['data' => $finding], 201);
    }

    public function actions(Request $request, string $engagement): JsonResponse
    {
        $eng = $this->engagement($request, $engagement);

        return response()->json([
            'data' => ActionItem::query()->where('engagement_id', $eng->id)->latest()->get(),
        ]);
    }

    public function storeAction(Request $request, string $engagement): JsonResponse
    {
        $eng = $this->engagement($request, $engagement);
        $this->ensureManage($eng);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'finding_id' => ['nullable', 'uuid', 'exists:findings,id'],
            'responsible_person' => ['nullable', 'string', 'max:255'],
            'department' => ['nullable', 'string', 'max:120'],
            'priority' => ['nullable', 'string', 'in:critical,high,medium,low'],
            'start_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date'],
            'estimated_budget' => ['nullable', 'numeric', 'min:0'],
        ]);

        $action = ActionItem::query()->create([
            ...$data,
            'client_id' => $eng->client_id,
            'engagement_id' => $eng->id,
            'reference' => 'ACT-'.Str::upper(Str::random(5)),
            'priority' => $data['priority'] ?? 'medium',
            'status' => 'open',
            'progress_percentage' => 0,
        ]);

        return response()->json(['data' => $action], 201);
    }

    public function updateAction(Request $request, string $engagement, string $action): JsonResponse
    {
        $eng = $this->engagement($request, $engagement);
        $this->ensureManage($eng);
        $item = ActionItem::query()->where('engagement_id', $eng->id)->findOrFail($action);

        $data = $request->validate([
            'status' => ['nullable', 'string', 'in:open,planned,in_progress,blocked,pending_validation,completed,rejected'],
            'progress_percentage' => ['nullable', 'integer', 'min:0', 'max:100'],
            'validation_result' => ['nullable', 'string'],
            'completion_evidence' => ['nullable', 'string'],
            'title' => ['sometimes', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'responsible_person' => ['nullable', 'string', 'max:255'],
            'due_date' => ['nullable', 'date'],
            'priority' => ['nullable', 'string'],
        ]);

        // Completed actions do not auto-close findings.
        if (($data['status'] ?? null) === 'completed' && empty($data['validation_result'])) {
            $data['status'] = 'pending_validation';
        }

        $item->update($data);

        return response()->json(['data' => $item->fresh()]);
    }
}
