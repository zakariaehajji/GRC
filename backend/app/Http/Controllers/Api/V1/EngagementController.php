<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Engagement\StoreEngagementRequest;
use App\Http\Requests\Engagement\UpdateEngagementRequest;
use App\Http\Resources\EngagementResource;
use App\Models\Client;
use App\Models\Engagement;
use App\Services\AuditLogger;
use App\Services\EngagementReferenceGenerator;
use App\Support\QueryHelpers;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class EngagementController extends Controller
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly EngagementReferenceGenerator $referenceGenerator,
    ) {
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Engagement::class);

        $query = Engagement::query()
            ->with(['client', 'consultant'])
            ->withCount('milestones')
            ->when($request->filled('client_id'), fn ($q) => $q->where('client_id', $request->string('client_id')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('search'), function ($q) use ($request) {
                $search = '%'.$request->string('search').'%';
                $q->where(function ($inner) use ($search) {
                    QueryHelpers::whereLike($inner, 'title', $search);
                    QueryHelpers::orWhereLike($inner, 'reference', $search);
                    QueryHelpers::orWhereLike($inner, 'engagement_type', $search);
                });
            });

        $sort = $request->string('sort', 'created_at')->toString();
        $direction = $request->string('direction', 'desc')->toString() === 'asc' ? 'asc' : 'desc';
        $allowed = ['created_at', 'title', 'status', 'start_date', 'reference'];
        if (! in_array($sort, $allowed, true)) {
            $sort = 'created_at';
        }

        return EngagementResource::collection(
            $query->orderBy($sort, $direction)->paginate(min((int) $request->input('per_page', 20), 100))
        );
    }

    public function store(StoreEngagementRequest $request): JsonResponse
    {
        $client = Client::query()->findOrFail($request->validated('client_id'));

        $engagement = Engagement::query()->create([
            ...$request->validated(),
            'reference' => $this->referenceGenerator->generate(),
            'status' => $request->validated('status') ?? 'draft',
            'consultant_id' => $request->validated('consultant_id') ?? $request->user()->id,
            'created_by' => $request->user()->id,
        ]);

        $this->auditLogger->log(
            'engagement.created',
            $engagement,
            null,
            $engagement->toArray(),
            $client->id,
            $engagement->id,
        );

        return (new EngagementResource($engagement->load(['client', 'consultant'])->loadCount('milestones')))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Engagement $engagement): EngagementResource
    {
        $this->authorize('view', $engagement);

        $engagement->load(['client', 'consultant', 'stakeholders', 'milestones'])
            ->loadCount('milestones');

        return new EngagementResource($engagement);
    }

    public function update(UpdateEngagementRequest $request, Engagement $engagement): EngagementResource
    {
        $old = $engagement->toArray();
        $engagement->update($request->validated());

        $this->auditLogger->log(
            'engagement.updated',
            $engagement,
            $old,
            $engagement->fresh()->toArray(),
            $engagement->client_id,
            $engagement->id,
        );

        return new EngagementResource(
            $engagement->fresh()->load(['client', 'consultant'])->loadCount('milestones')
        );
    }

    public function destroy(Engagement $engagement): JsonResponse
    {
        $this->authorize('delete', $engagement);

        $old = $engagement->toArray();
        $engagement->delete();

        $this->auditLogger->log(
            'engagement.deleted',
            $engagement,
            $old,
            null,
            $engagement->client_id,
            $engagement->id,
        );

        return response()->json(['message' => 'Engagement deleted.']);
    }

    public function dashboard(Engagement $engagement): JsonResponse
    {
        $this->authorize('view', $engagement);

        $engagement->loadCount(['milestones', 'stakeholders']);

        $milestonesCompleted = $engagement->milestones()->where('status', 'completed')->count();
        $milestonesTotal = $engagement->milestones_count;

        return response()->json([
            'data' => [
                'engagement' => new EngagementResource($engagement->load(['client', 'consultant'])),
                'kpis' => [
                    'status' => $engagement->status,
                    'milestones_total' => $milestonesTotal,
                    'milestones_completed' => $milestonesCompleted,
                    'milestones_progress' => $milestonesTotal > 0
                        ? round(($milestonesCompleted / $milestonesTotal) * 100, 1)
                        : 0,
                    'stakeholders_count' => $engagement->stakeholders_count,
                    'selected_frameworks_count' => count($engagement->selected_frameworks ?? []),
                ],
            ],
        ]);
    }
}
