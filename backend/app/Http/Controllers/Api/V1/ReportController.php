<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\Concerns\ResolvesEngagement;
use App\Http\Controllers\Controller;
use App\Models\ActionItem;
use App\Models\ControlAssessment;
use App\Models\Finding;
use App\Models\MaturityAssessment;
use App\Models\Report;
use App\Models\ReportSnapshot;
use App\Models\ReportTemplate;
use App\Models\Risk;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ReportController extends Controller
{
    use ResolvesEngagement;

    public function templates(): JsonResponse
    {
        return response()->json(['data' => ReportTemplate::query()->orderBy('name')->get()]);
    }

    public function index(Request $request, string $engagement): JsonResponse
    {
        $eng = $this->engagement($request, $engagement);

        return response()->json([
            'data' => Report::query()->with('template')->where('engagement_id', $eng->id)->latest()->get(),
        ]);
    }

    public function generate(Request $request, string $engagement): JsonResponse
    {
        $eng = $this->engagement($request, $engagement);
        $this->ensureManage($eng);

        $data = $request->validate([
            'report_template_id' => ['required', 'uuid', 'exists:report_templates,id'],
            'format' => ['required', 'string', 'in:pdf,docx,xlsx'],
            'title' => ['nullable', 'string', 'max:255'],
            'classification' => ['nullable', 'string', 'max:50'],
        ]);

        $template = ReportTemplate::query()->findOrFail($data['report_template_id']);
        $payload = $this->buildPayload($eng->id, $eng->client_id, $template->code);

        $report = Report::query()->create([
            'client_id' => $eng->client_id,
            'engagement_id' => $eng->id,
            'report_template_id' => $template->id,
            'reference' => 'RPT-'.now()->format('Ymd').'-'.Str::upper(Str::random(4)),
            'title' => $data['title'] ?? $template->name,
            'format' => $data['format'],
            'classification' => $data['classification'] ?? 'confidential',
            'version' => '1.0',
            'status' => 'generated',
            'author_id' => $request->user()->id,
            'issue_date' => now()->toDateString(),
            'metadata' => ['template_code' => $template->code],
        ]);

        $snapshot = ReportSnapshot::query()->create([
            'report_id' => $report->id,
            'payload' => $payload,
            'checksum' => hash('sha256', json_encode($payload)),
            'is_immutable' => true,
        ]);

        $path = "reports/{$eng->id}/{$report->id}.json";
        Storage::disk('local')->put($path, json_encode($payload, JSON_PRETTY_PRINT));
        $report->update(['storage_path' => $path]);

        $aiUrl = config('services.ai.url');
        if ($aiUrl) {
            try {
                Http::timeout(20)
                    ->withHeaders(['X-Internal-Token' => config('services.ai.token')])
                    ->post(rtrim($aiUrl, '/').'/v1/reports/generate', [
                        'report_id' => $report->id,
                        'format' => $data['format'],
                        'template_code' => $template->code,
                        'payload' => $payload,
                    ]);
            } catch (\Throwable) {
                // Snapshot remains available even if rendering service is offline.
            }
        }

        return response()->json([
            'data' => $report->fresh('template'),
            'snapshot_id' => $snapshot->id,
            'message' => 'Report snapshot saved. Approved reports are immutable.',
        ], 201);
    }

    public function approve(Request $request, string $engagement, string $report): JsonResponse
    {
        $eng = $this->engagement($request, $engagement);
        $this->ensureManage($eng);
        $item = Report::query()->where('engagement_id', $eng->id)->findOrFail($report);
        abort_if($item->status === 'approved', 422, 'Approved reports cannot be modified.');

        $item->update([
            'status' => 'approved',
            'reviewer_name' => $request->user()->name,
        ]);

        return response()->json(['data' => $item->fresh()]);
    }

    private function buildPayload(string $engagementId, string $clientId, string $templateCode): array
    {
        return [
            'template_code' => $templateCode,
            'generated_at' => now()->toIso8601String(),
            'client_id' => $clientId,
            'engagement_id' => $engagementId,
            'risks' => Risk::query()->where('engagement_id', $engagementId)->get()->toArray(),
            'findings' => Finding::query()->where('engagement_id', $engagementId)->get()->toArray(),
            'actions' => ActionItem::query()->where('engagement_id', $engagementId)->get()->toArray(),
            'control_assessments' => ControlAssessment::query()->where('engagement_id', $engagementId)->get()->toArray(),
            'maturity' => MaturityAssessment::query()->where('engagement_id', $engagementId)->get()->toArray(),
            'limitations' => [
                'This report reflects consultant assessment status at generation time.',
                'Implementation status is not a certification or legal compliance declaration.',
            ],
        ];
    }
}
