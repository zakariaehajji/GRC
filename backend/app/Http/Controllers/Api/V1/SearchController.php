<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Engagement;
use App\Support\QueryHelpers;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Client::class);

        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json([
                'data' => [
                    'clients' => [],
                    'engagements' => [],
                ],
            ]);
        }

        $term = '%'.$q.'%';

        $clients = Client::query()
            ->where(function ($inner) use ($term) {
                QueryHelpers::whereLike($inner, 'company_name', $term);
                QueryHelpers::orWhereLike($inner, 'legal_name', $term);
                QueryHelpers::orWhereLike($inner, 'industry', $term);
                QueryHelpers::orWhereLike($inner, 'city', $term);
                QueryHelpers::orWhereLike($inner, 'email', $term);
            })
            ->orderBy('company_name')
            ->limit(8)
            ->get(['id', 'company_name', 'industry', 'city', 'country', 'status']);

        $engagements = Engagement::query()
            ->with(['client:id,company_name'])
            ->where(function ($inner) use ($term) {
                QueryHelpers::whereLike($inner, 'reference', $term);
                QueryHelpers::orWhereLike($inner, 'title', $term);
                QueryHelpers::orWhereLike($inner, 'engagement_type', $term);
            })
            ->orderByDesc('created_at')
            ->limit(8)
            ->get(['id', 'client_id', 'reference', 'title', 'status', 'engagement_type']);

        return response()->json([
            'data' => [
                'clients' => $clients,
                'engagements' => $engagements,
            ],
        ]);
    }
}
