<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Engagement\StoreStakeholderRequest;
use App\Http\Requests\Engagement\UpdateStakeholderRequest;
use App\Http\Resources\EngagementStakeholderResource;
use App\Models\Engagement;
use App\Models\EngagementStakeholder;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class EngagementStakeholderController extends Controller
{
    public function __construct(private readonly AuditLogger $auditLogger)
    {
    }

    public function index(Engagement $engagement): AnonymousResourceCollection
    {
        $this->authorize('view', $engagement);

        return EngagementStakeholderResource::collection(
            $engagement->stakeholders()->orderBy('name')->get()
        );
    }

    public function store(StoreStakeholderRequest $request, Engagement $engagement): JsonResponse
    {
        $stakeholder = $engagement->stakeholders()->create([
            ...$request->validated(),
            'client_id' => $engagement->client_id,
        ]);

        $this->auditLogger->log(
            'engagement_stakeholder.created',
            $stakeholder,
            null,
            $stakeholder->toArray(),
            $engagement->client_id,
            $engagement->id,
        );

        return (new EngagementStakeholderResource($stakeholder))
            ->response()
            ->setStatusCode(201);
    }

    public function update(
        UpdateStakeholderRequest $request,
        Engagement $engagement,
        EngagementStakeholder $stakeholder,
    ): EngagementStakeholderResource {
        abort_unless($stakeholder->engagement_id === $engagement->id, 404);

        $old = $stakeholder->toArray();
        $stakeholder->update($request->validated());

        $this->auditLogger->log(
            'engagement_stakeholder.updated',
            $stakeholder,
            $old,
            $stakeholder->fresh()->toArray(),
            $engagement->client_id,
            $engagement->id,
        );

        return new EngagementStakeholderResource($stakeholder->fresh());
    }

    public function destroy(Engagement $engagement, EngagementStakeholder $stakeholder): JsonResponse
    {
        $this->authorize('update', $engagement);
        abort_unless($stakeholder->engagement_id === $engagement->id, 404);

        $old = $stakeholder->toArray();
        $stakeholder->delete();

        $this->auditLogger->log(
            'engagement_stakeholder.deleted',
            $stakeholder,
            $old,
            null,
            $engagement->client_id,
            $engagement->id,
        );

        return response()->json(['message' => 'Stakeholder deleted.']);
    }
}
