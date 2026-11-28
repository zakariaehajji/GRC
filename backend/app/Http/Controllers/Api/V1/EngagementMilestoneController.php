<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Engagement\StoreMilestoneRequest;
use App\Http\Requests\Engagement\UpdateMilestoneRequest;
use App\Http\Resources\EngagementMilestoneResource;
use App\Models\Engagement;
use App\Models\EngagementMilestone;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class EngagementMilestoneController extends Controller
{
    public function __construct(private readonly AuditLogger $auditLogger)
    {
    }

    public function index(Engagement $engagement): AnonymousResourceCollection
    {
        $this->authorize('view', $engagement);

        return EngagementMilestoneResource::collection($engagement->milestones);
    }

    public function store(StoreMilestoneRequest $request, Engagement $engagement): JsonResponse
    {
        $milestone = $engagement->milestones()->create([
            ...$request->validated(),
            'client_id' => $engagement->client_id,
            'status' => $request->validated('status') ?? 'pending',
            'sort_order' => $request->validated('sort_order') ?? ($engagement->milestones()->count() + 1),
        ]);

        $this->auditLogger->log(
            'engagement_milestone.created',
            $milestone,
            null,
            $milestone->toArray(),
            $engagement->client_id,
            $engagement->id,
        );

        return (new EngagementMilestoneResource($milestone))
            ->response()
            ->setStatusCode(201);
    }

    public function update(
        UpdateMilestoneRequest $request,
        Engagement $engagement,
        EngagementMilestone $milestone,
    ): EngagementMilestoneResource {
        abort_unless($milestone->engagement_id === $engagement->id, 404);

        $old = $milestone->toArray();
        $milestone->update($request->validated());

        $this->auditLogger->log(
            'engagement_milestone.updated',
            $milestone,
            $old,
            $milestone->fresh()->toArray(),
            $engagement->client_id,
            $engagement->id,
        );

        return new EngagementMilestoneResource($milestone->fresh());
    }

    public function destroy(Engagement $engagement, EngagementMilestone $milestone): JsonResponse
    {
        $this->authorize('update', $engagement);
        abort_unless($milestone->engagement_id === $engagement->id, 404);

        $old = $milestone->toArray();
        $milestone->delete();

        $this->auditLogger->log(
            'engagement_milestone.deleted',
            $milestone,
            $old,
            null,
            $engagement->client_id,
            $engagement->id,
        );

        return response()->json(['message' => 'Milestone deleted.']);
    }
}
