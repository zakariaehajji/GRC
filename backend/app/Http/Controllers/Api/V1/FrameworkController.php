<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Control;
use App\Models\Framework;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FrameworkController extends Controller
{
    public function index(): JsonResponse
    {
        $items = Framework::query()
            ->with(['versions' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('name')
            ->get()
            ->map(function (Framework $framework) {
                $data = $framework->toArray();
                $data['is_demo'] = ! $framework->is_licensed_content;
                $data['disclaimer'] = $framework->is_licensed_content
                    ? null
                    : 'DEMO PLACEHOLDER — not official licensed framework content.';

                return $data;
            });

        return response()->json(['data' => $items]);
    }

    public function show(string $framework): JsonResponse
    {
        $item = Framework::query()
            ->with(['versions.domains', 'versions.controls'])
            ->findOrFail($framework);

        return response()->json(['data' => $item]);
    }

    public function controls(Request $request, string $framework): JsonResponse
    {
        $item = Framework::query()->findOrFail($framework);
        $versionId = $request->input('framework_version_id')
            ?? $item->versions()->where('is_active', true)->value('id');

        $controls = Control::query()
            ->where('framework_version_id', $versionId)
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%'.$request->string('search').'%';
                $q->where(function ($inner) use ($term) {
                    $inner->where('reference', 'like', $term)->orWhere('title', 'like', $term);
                });
            })
            ->orderBy('reference')
            ->paginate(100);

        return response()->json(['data' => $controls]);
    }
}
