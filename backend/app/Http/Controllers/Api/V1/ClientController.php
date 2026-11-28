<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Client\StoreClientRequest;
use App\Http\Requests\Client\UpdateClientRequest;
use App\Http\Resources\ClientResource;
use App\Http\Resources\EngagementResource;
use App\Models\Client;
use App\Services\AuditLogger;
use App\Support\QueryHelpers;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ClientController extends Controller
{
    public function __construct(private readonly AuditLogger $auditLogger)
    {
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Client::class);

        $query = Client::query()
            ->withCount('engagements')
            ->when($request->filled('search'), function ($q) use ($request) {
                $search = '%'.$request->string('search').'%';
                $q->where(function ($inner) use ($search) {
                    QueryHelpers::whereLike($inner, 'company_name', $search);
                    QueryHelpers::orWhereLike($inner, 'legal_name', $search);
                    QueryHelpers::orWhereLike($inner, 'email', $search);
                    QueryHelpers::orWhereLike($inner, 'industry', $search);
                    QueryHelpers::orWhereLike($inner, 'city', $search);
                });
            })
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('industry'), fn ($q) => $q->where('industry', $request->string('industry')))
            ->when($request->filled('country'), fn ($q) => $q->where('country', $request->string('country')));

        $sort = $request->string('sort', 'created_at')->toString();
        $direction = $request->string('direction', 'desc')->toString() === 'asc' ? 'asc' : 'desc';
        $allowedSorts = ['company_name', 'created_at', 'status', 'industry', 'city'];
        if (! in_array($sort, $allowedSorts, true)) {
            $sort = 'created_at';
        }

        $clients = $query->orderBy($sort, $direction)
            ->paginate(min((int) $request->input('per_page', 20), 100));

        return ClientResource::collection($clients);
    }

    public function store(StoreClientRequest $request): JsonResponse
    {
        $client = Client::query()->create([
            ...$request->validated(),
            'status' => $request->validated('status') ?? 'active',
            'created_by' => $request->user()->id,
        ]);

        $this->auditLogger->log('client.created', $client, null, $client->toArray(), $client->id);

        return (new ClientResource($client->loadCount('engagements')))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Client $client): ClientResource
    {
        $this->authorize('view', $client);

        $client->load(['contacts', 'departments', 'locations', 'engagements.consultant'])
            ->loadCount('engagements');

        return new ClientResource($client);
    }

    public function update(UpdateClientRequest $request, Client $client): ClientResource
    {
        $old = $client->toArray();
        $client->update($request->validated());

        $this->auditLogger->log('client.updated', $client, $old, $client->fresh()->toArray(), $client->id);

        return new ClientResource($client->fresh()->loadCount('engagements'));
    }

    public function destroy(Client $client): JsonResponse
    {
        $this->authorize('delete', $client);

        $old = $client->toArray();
        $client->delete();

        $this->auditLogger->log('client.deleted', $client, $old, null, $client->id);

        return response()->json(['message' => 'Client deleted.']);
    }

    public function archive(Client $client): ClientResource
    {
        $this->authorize('archive', $client);

        $old = $client->toArray();
        $client->update(['status' => 'archived']);

        $this->auditLogger->log('client.archived', $client, $old, $client->fresh()->toArray(), $client->id);

        return new ClientResource($client->fresh()->loadCount('engagements'));
    }

    public function restore(Client $client): ClientResource
    {
        $this->authorize('restore', $client);

        $old = $client->toArray();
        $client->update(['status' => 'active']);

        $this->auditLogger->log('client.restored', $client, $old, $client->fresh()->toArray(), $client->id);

        return new ClientResource($client->fresh()->loadCount('engagements'));
    }

    public function engagements(Client $client): AnonymousResourceCollection
    {
        $this->authorize('view', $client);

        $engagements = $client->engagements()
            ->with(['consultant'])
            ->withCount('milestones')
            ->latest()
            ->paginate(20);

        return EngagementResource::collection($engagements);
    }
}
