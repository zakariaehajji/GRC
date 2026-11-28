<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Client\StoreClientContactRequest;
use App\Http\Requests\Client\UpdateClientContactRequest;
use App\Http\Resources\ClientContactResource;
use App\Models\Client;
use App\Models\ClientContact;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class ClientContactController extends Controller
{
    public function __construct(private readonly AuditLogger $auditLogger)
    {
    }

    public function index(Client $client): AnonymousResourceCollection
    {
        $this->authorize('view', $client);

        return ClientContactResource::collection(
            $client->contacts()->orderByDesc('is_primary')->orderBy('name')->get()
        );
    }

    public function store(StoreClientContactRequest $request, Client $client): JsonResponse
    {
        $contact = DB::transaction(function () use ($request, $client) {
            if ($request->boolean('is_primary')) {
                $client->contacts()->update(['is_primary' => false]);
            }

            return $client->contacts()->create($request->validated());
        });

        $this->auditLogger->log('client_contact.created', $contact, null, $contact->toArray(), $client->id);

        return (new ClientContactResource($contact))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateClientContactRequest $request, Client $client, ClientContact $contact): ClientContactResource
    {
        abort_unless($contact->client_id === $client->id, 404);

        $old = $contact->toArray();

        DB::transaction(function () use ($request, $client, $contact) {
            if ($request->boolean('is_primary')) {
                $client->contacts()->where('id', '!=', $contact->id)->update(['is_primary' => false]);
            }

            $contact->update($request->validated());
        });

        $this->auditLogger->log('client_contact.updated', $contact, $old, $contact->fresh()->toArray(), $client->id);

        return new ClientContactResource($contact->fresh());
    }

    public function destroy(Client $client, ClientContact $contact): JsonResponse
    {
        $this->authorize('update', $client);
        abort_unless($contact->client_id === $client->id, 404);

        $old = $contact->toArray();
        $contact->delete();

        $this->auditLogger->log('client_contact.deleted', $contact, $old, null, $client->id);

        return response()->json(['message' => 'Contact deleted.']);
    }
}
