<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\Concerns\ResolvesEngagement;
use App\Http\Controllers\Controller;
use App\Models\Asset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AssetController extends Controller
{
    use ResolvesEngagement;

    public function index(Request $request, string $engagement): JsonResponse
    {
        $eng = $this->engagement($request, $engagement);

        $query = Asset::query()
            ->where('engagement_id', $eng->id)
            ->when($request->filled('category'), fn ($q) => $q->where('category', $request->string('category')))
            ->when($request->filled('criticality'), fn ($q) => $q->where('criticality', $request->string('criticality')))
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%'.$request->string('search').'%';
                $q->where(function ($inner) use ($term) {
                    $inner->where('name', 'like', $term)
                        ->orWhere('reference', 'like', $term)
                        ->orWhere('owner_name', 'like', $term);
                });
            });

        return response()->json([
            'data' => $query->latest()->paginate(min((int) $request->input('per_page', 50), 200)),
        ]);
    }

    public function store(Request $request, string $engagement): JsonResponse
    {
        $eng = $this->engagement($request, $engagement);
        $this->ensureManage($eng);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:50'],
            'reference' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'manufacturer' => ['nullable', 'string', 'max:120'],
            'model' => ['nullable', 'string', 'max:120'],
            'operating_system' => ['nullable', 'string', 'max:120'],
            'ip_address' => ['nullable', 'string', 'max:64'],
            'location' => ['nullable', 'string', 'max:255'],
            'owner_name' => ['nullable', 'string', 'max:255'],
            'department' => ['nullable', 'string', 'max:120'],
            'criticality' => ['nullable', 'string', 'max:50'],
            'confidentiality' => ['nullable', 'integer', 'min:1', 'max:5'],
            'integrity' => ['nullable', 'integer', 'min:1', 'max:5'],
            'availability' => ['nullable', 'integer', 'min:1', 'max:5'],
            'data_classification' => ['nullable', 'string', 'max:50'],
            'lifecycle_status' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string'],
        ]);

        $asset = Asset::query()->create([
            ...$data,
            'client_id' => $eng->client_id,
            'engagement_id' => $eng->id,
            'reference' => $data['reference'] ?? 'AST-'.Str::upper(Str::random(6)),
            'criticality' => $data['criticality'] ?? 'medium',
            'lifecycle_status' => $data['lifecycle_status'] ?? 'active',
        ]);

        return response()->json(['data' => $asset], 201);
    }

    public function show(Request $request, string $engagement, string $asset): JsonResponse
    {
        $eng = $this->engagement($request, $engagement);
        $item = Asset::query()->where('engagement_id', $eng->id)->findOrFail($asset);

        return response()->json(['data' => $item]);
    }

    public function update(Request $request, string $engagement, string $asset): JsonResponse
    {
        $eng = $this->engagement($request, $engagement);
        $this->ensureManage($eng);
        $item = Asset::query()->where('engagement_id', $eng->id)->findOrFail($asset);
        $item->update($request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'category' => ['sometimes', 'required', 'string', 'max:50'],
            'description' => ['nullable', 'string'],
            'manufacturer' => ['nullable', 'string', 'max:120'],
            'model' => ['nullable', 'string', 'max:120'],
            'operating_system' => ['nullable', 'string', 'max:120'],
            'ip_address' => ['nullable', 'string', 'max:64'],
            'location' => ['nullable', 'string', 'max:255'],
            'owner_name' => ['nullable', 'string', 'max:255'],
            'department' => ['nullable', 'string', 'max:120'],
            'criticality' => ['nullable', 'string', 'max:50'],
            'confidentiality' => ['nullable', 'integer', 'min:1', 'max:5'],
            'integrity' => ['nullable', 'integer', 'min:1', 'max:5'],
            'availability' => ['nullable', 'integer', 'min:1', 'max:5'],
            'data_classification' => ['nullable', 'string', 'max:50'],
            'lifecycle_status' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string'],
        ]));

        return response()->json(['data' => $item->fresh()]);
    }

    public function destroy(Request $request, string $engagement, string $asset): JsonResponse
    {
        $eng = $this->engagement($request, $engagement);
        $this->ensureManage($eng);
        Asset::query()->where('engagement_id', $eng->id)->findOrFail($asset)->delete();

        return response()->json(['message' => 'Asset deleted.']);
    }

    public function importCsv(Request $request, string $engagement): JsonResponse
    {
        $eng = $this->engagement($request, $engagement);
        $this->ensureManage($eng);

        $request->validate(['file' => ['required', 'file', 'mimes:csv,txt']]);
        $handle = fopen($request->file('file')->getRealPath(), 'r');
        $header = null;
        $created = 0;

        while (($row = fgetcsv($handle)) !== false) {
            if (! $header) {
                $header = array_map(fn ($h) => Str::snake(trim($h)), $row);
                continue;
            }
            $data = array_combine($header, $row);
            if (! $data || empty($data['name'])) {
                continue;
            }
            Asset::query()->create([
                'client_id' => $eng->client_id,
                'engagement_id' => $eng->id,
                'name' => $data['name'],
                'category' => $data['category'] ?? 'hardware',
                'reference' => $data['reference'] ?? 'AST-'.Str::upper(Str::random(6)),
                'criticality' => $data['criticality'] ?? 'medium',
                'owner_name' => $data['owner_name'] ?? null,
                'department' => $data['department'] ?? null,
                'lifecycle_status' => $data['lifecycle_status'] ?? 'active',
            ]);
            $created++;
        }
        fclose($handle);

        return response()->json(['message' => "Imported {$created} assets.", 'created' => $created]);
    }
}
