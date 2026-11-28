<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\Concerns\ResolvesEngagement;
use App\Http\Controllers\Controller;
use App\Models\BusinessProcess;
use App\Models\ClientStakeholder;
use App\Models\Department;
use App\Models\DiscoveryRecord;
use App\Models\Location;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DiscoveryController extends Controller
{
    use ResolvesEngagement;

    public function show(Request $request, string $engagement): JsonResponse
    {
        $eng = $this->engagement($request, $engagement);
        $clientId = $eng->client_id;

        $sections = [
            'organization', 'business_operations', 'it_infrastructure', 'security_organization',
        ];

        foreach ($sections as $section) {
            DiscoveryRecord::query()->firstOrCreate(
                ['engagement_id' => $eng->id, 'section' => $section],
                [
                    'client_id' => $clientId,
                    'title' => str($section)->replace('_', ' ')->title(),
                    'content' => null,
                    'completion_percent' => 0,
                    'status' => 'in_progress',
                ]
            );
        }

        return response()->json([
            'data' => [
                'records' => DiscoveryRecord::query()->where('engagement_id', $eng->id)->get(),
                'departments' => Department::query()->where('client_id', $clientId)->get(),
                'locations' => Location::query()->where('client_id', $clientId)->get(),
                'business_processes' => BusinessProcess::query()
                    ->where('client_id', $clientId)
                    ->where(fn ($q) => $q->whereNull('engagement_id')->orWhere('engagement_id', $eng->id))
                    ->get(),
                'stakeholders' => ClientStakeholder::query()->where('client_id', $clientId)->get(),
            ],
        ]);
    }

    public function updateRecord(Request $request, string $engagement, string $record): JsonResponse
    {
        $eng = $this->engagement($request, $engagement);
        $this->ensureManage($eng);

        $discovery = DiscoveryRecord::query()
            ->where('engagement_id', $eng->id)
            ->where('id', $record)
            ->firstOrFail();

        $data = $request->validate([
            'title' => ['sometimes', 'string', 'max:255'],
            'content' => ['nullable', 'string'],
            'completion_percent' => ['nullable', 'integer', 'min:0', 'max:100'],
            'status' => ['nullable', 'string', 'max:50'],
        ]);

        $discovery->update([...$data, 'updated_by' => $request->user()->id]);

        return response()->json(['data' => $discovery->fresh()]);
    }

    public function storeProcess(Request $request, string $engagement): JsonResponse
    {
        $eng = $this->engagement($request, $engagement);
        $this->ensureManage($eng);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string'],
            'criticality' => ['nullable', 'string', 'max:50'],
            'owner_name' => ['nullable', 'string', 'max:255'],
            'dependencies' => ['nullable', 'string'],
            'continuity_requirements' => ['nullable', 'string'],
        ]);

        $process = BusinessProcess::query()->create([
            ...$data,
            'client_id' => $eng->client_id,
            'engagement_id' => $eng->id,
            'criticality' => $data['criticality'] ?? 'medium',
        ]);

        return response()->json(['data' => $process], 201);
    }

    public function storeDepartment(Request $request, string $engagement): JsonResponse
    {
        $eng = $this->engagement($request, $engagement);
        $this->ensureManage($eng);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string'],
            'manager_name' => ['nullable', 'string', 'max:255'],
        ]);

        $department = Department::query()->create([...$data, 'client_id' => $eng->client_id]);

        return response()->json(['data' => $department], 201);
    }

    public function storeLocation(Request $request, string $engagement): JsonResponse
    {
        $eng = $this->engagement($request, $engagement);
        $this->ensureManage($eng);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['nullable', 'string', 'max:50'],
            'country' => ['nullable', 'string', 'max:120'],
            'city' => ['nullable', 'string', 'max:120'],
            'address' => ['nullable', 'string'],
            'is_primary' => ['nullable', 'boolean'],
        ]);

        $location = Location::query()->create([...$data, 'client_id' => $eng->client_id]);

        return response()->json(['data' => $location], 201);
    }

    public function storeStakeholder(Request $request, string $engagement): JsonResponse
    {
        $eng = $this->engagement($request, $engagement);
        $this->ensureManage($eng);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'role' => ['nullable', 'string', 'max:120'],
            'email' => ['nullable', 'email'],
            'telephone' => ['nullable', 'string', 'max:50'],
            'organization' => ['nullable', 'string', 'max:255'],
            'department' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string'],
        ]);

        $stakeholder = ClientStakeholder::query()->create([...$data, 'client_id' => $eng->client_id]);

        return response()->json(['data' => $stakeholder], 201);
    }
}
