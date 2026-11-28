<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\Engagement;
use App\Models\Evidence;
use App\Models\FieldTask;
use App\Models\FieldTaskProof;
use App\Services\FieldWorkService;
use App\Services\StageReportService;
use App\Support\FieldPlaybookI18n;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FieldWorkController extends Controller
{
    public function __construct(
        private readonly FieldWorkService $fieldWork,
        private readonly StageReportService $stageReports,
    ) {
    }

    public function me(Request $request): JsonResponse
    {
        $lang = $this->lang($request);
        $member = $this->fieldWork->membershipFor($request->user());
        if (! $member) {
            return response()->json([
                'data' => null,
                'message' => $lang === 'ar' ? 'لا يوجد تعيين ميداني لهذا المستخدم.' : 'Aucune affectation terrain pour cet utilisateur.',
            ]);
        }

        $engagement = Engagement::query()->with('client')->findOrFail($member->engagement_id);
        $state = $this->fieldWork->ensureState($engagement);

        return response()->json([
            'data' => [
                'member' => $member,
                'role_label' => FieldPlaybookI18n::roleLabel($member->field_role, $lang),
                'engagement' => $engagement,
                'state' => $state,
                'lang' => $lang,
            ],
        ]);
    }

    public function today(Request $request): JsonResponse
    {
        $lang = $this->lang($request);
        $member = $this->requireMembership($request);
        $engagement = Engagement::query()->with('client')->findOrFail($member->engagement_id);
        $state = $this->fieldWork->ensureState($engagement);
        $tasks = $this->fieldWork->ensureTodayTasks($engagement, $request->user())
            ->map(fn ($task) => FieldPlaybookI18n::localize($task->toArray(), $lang))
            ->values();

        return response()->json([
            'data' => [
                'day' => $state->current_day,
                'day_started_on' => $state->day_started_on,
                'role' => $member->field_role,
                'role_label' => FieldPlaybookI18n::roleLabel($member->field_role, $lang),
                'lang' => $lang,
                'engagement' => [
                    'id' => $engagement->id,
                    'reference' => $engagement->reference,
                    'title' => $engagement->title,
                    'client' => $engagement->client?->company_name,
                ],
                'tasks' => $tasks,
                'remaining' => $this->localizeRemaining($this->fieldWork->remainingWork($engagement), $lang),
            ],
        ]);
    }

    public function showTask(Request $request, string $task): JsonResponse
    {
        $lang = $this->lang($request);
        $item = $this->ownedTask($request, $task);
        $item->load(['proofs', 'assignee:id,name,email', 'engagement.client']);
        $data = FieldPlaybookI18n::localize($item->toArray(), $lang);
        $data['proofs'] = $item->proofs;
        $data['assignee'] = $item->assignee;
        $data['engagement'] = $item->engagement;

        return response()->json(['data' => $data]);
    }

    public function startTask(Request $request, string $task): JsonResponse
    {
        $item = $this->ownedTask($request, $task);
        if ($item->status === 'todo') {
            $item->update([
                'status' => 'in_progress',
                'started_at' => now(),
            ]);
        }

        return response()->json(['data' => $item->fresh('proofs')]);
    }

    public function updateChecklist(Request $request, string $task): JsonResponse
    {
        $item = $this->ownedTask($request, $task);
        $data = $request->validate([
            'checklist_progress' => ['required', 'array'],
        ]);

        $item->update([
            'checklist_progress' => $data['checklist_progress'],
            'status' => $item->status === 'todo' ? 'in_progress' : $item->status,
            'started_at' => $item->started_at ?? now(),
        ]);

        return response()->json(['data' => $item->fresh('proofs')]);
    }

    public function completeTask(Request $request, string $task): JsonResponse
    {
        $item = $this->ownedTask($request, $task);
        $data = $request->validate([
            'completion_notes' => ['nullable', 'string'],
            'checklist_progress' => ['nullable', 'array'],
        ]);

        if (($item->expected_proofs ?? []) !== [] && $item->proofs()->count() === 0) {
            abort(422, 'Upload at least one proof (photo/file) before completing this task.');
        }

        $item->update([
            'status' => 'done',
            'completed_at' => now(),
            'completion_notes' => $data['completion_notes'] ?? $item->completion_notes,
            'checklist_progress' => $data['checklist_progress'] ?? $item->checklist_progress,
            'started_at' => $item->started_at ?? now(),
        ]);

        return response()->json(['data' => $item->fresh('proofs')]);
    }

    public function uploadProof(Request $request, string $task): JsonResponse
    {
        $item = $this->ownedTask($request, $task);
        $eng = Engagement::query()->findOrFail($item->engagement_id);

        $data = $request->validate([
            'file' => ['required', 'file', 'max:20480'],
            'label' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
        ]);

        $file = $request->file('file');
        $disk = config('filesystems.evidence_disk', 'local');
        if ($disk === 's3' && (! config('filesystems.disks.s3.key') || ! config('filesystems.disks.s3.bucket'))) {
            $disk = 'local';
        }

        $path = $file->store("field-proofs/{$eng->id}/{$item->id}", $disk);
        $hash = hash_file('sha256', $file->getRealPath());

        $document = Document::query()->create([
            'client_id' => $eng->client_id,
            'engagement_id' => $eng->id,
            'reference' => 'DOC-'.Str::upper(Str::random(6)),
            'name' => $file->getClientOriginalName(),
            'description' => $data['notes'] ?? ('Field proof for '.$item->code),
            'category' => 'field_proof',
            'collection_method' => 'field_mobile',
            'collection_date' => now()->toDateString(),
            'uploaded_by' => $request->user()->id,
            'confidentiality_level' => 'confidential',
            'review_status' => 'pending',
        ]);

        DocumentVersion::query()->create([
            'document_id' => $document->id,
            'version_number' => 1,
            'disk' => $disk,
            'path' => $path,
            'original_filename' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'size_bytes' => $file->getSize(),
            'file_hash' => $hash,
            'uploaded_by' => $request->user()->id,
        ]);

        $evidence = Evidence::query()->create([
            'document_id' => $document->id,
            'client_id' => $eng->client_id,
            'engagement_id' => $eng->id,
            'title' => $data['label'] ?? ($item->title.' proof'),
            'summary' => $data['notes'] ?? null,
            'status' => 'collected',
        ]);

        $proof = FieldTaskProof::query()->create([
            'field_task_id' => $item->id,
            'engagement_id' => $eng->id,
            'uploaded_by' => $request->user()->id,
            'evidence_id' => $evidence->id,
            'label' => $data['label'] ?? $item->title,
            'disk' => $disk,
            'path' => $path,
            'original_filename' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'size_bytes' => $file->getSize(),
            'file_hash' => $hash,
            'notes' => $data['notes'] ?? null,
        ]);

        if ($item->status === 'todo') {
            $item->update(['status' => 'in_progress', 'started_at' => now()]);
        }

        return response()->json(['data' => $proof], 201);
    }

    public function progress(Request $request): JsonResponse
    {
        $lang = $this->lang($request);
        $member = $this->requireMembership($request);
        abort_unless($member->field_role === 'project_manager' || $request->user()->hasRole('admin'), 403);

        $engagement = Engagement::query()->findOrFail($member->engagement_id);
        $progress = $this->fieldWork->progress($engagement);
        $progress['tasks'] = collect($progress['tasks'])
            ->map(fn ($task) => FieldPlaybookI18n::localize($task->toArray(), $lang))
            ->values();
        $progress['remaining'] = $this->localizeRemaining($progress['remaining'], $lang);

        return response()->json(['data' => $progress]);
    }

    public function remaining(Request $request): JsonResponse
    {
        $lang = $this->lang($request);
        $member = $this->requireMembership($request);
        $engagement = Engagement::query()->findOrFail($member->engagement_id);

        return response()->json([
            'data' => $this->localizeRemaining($this->fieldWork->remainingWork($engagement), $lang),
        ]);
    }

    public function advanceDay(Request $request): JsonResponse
    {
        $member = $this->requireMembership($request);
        abort_unless($member->field_role === 'project_manager' || $request->user()->hasRole('admin'), 403);

        $engagement = Engagement::query()->findOrFail($member->engagement_id);
        $lang = $this->lang($request);
        $currentDay = (int) $this->fieldWork->ensureState($engagement)->current_day;
        $openToday = FieldTask::query()
            ->where('engagement_id', $engagement->id)
            ->where('day_number', $currentDay)
            ->whereIn('status', ['todo', 'in_progress', 'blocked'])
            ->count();
        abort_if(
            $openToday > 0,
            422,
            $lang === 'ar'
                ? 'أكملوا مهام اليوم قبل إنشاء التقرير والتقدم.'
                : 'Terminez les tâches du jour avant le rapport et l’avancement.'
        );

        $stageReport = $this->stageReports->persist($engagement, $currentDay, $lang, $request->user()->id);
        $state = $this->fieldWork->advanceDay($engagement);

        return response()->json([
            'data' => $state,
            'stage_report' => $stageReport,
            'message' => $state->status === 'completed'
                ? ($lang === 'ar' ? 'اكتمل دليل العمل الميداني.' : 'Playbook terrain terminé.')
                : ($lang === 'ar'
                    ? "تم حفظ تقرير اليوم {$currentDay} والتقدم إلى اليوم {$state->current_day}."
                    : "Rapport jour {$currentDay} enregistré — passage au jour {$state->current_day}."),
        ]);
    }

    public function stageReport(Request $request): JsonResponse
    {
        $lang = $this->lang($request);
        $member = $this->requireMembership($request);
        $engagement = Engagement::query()->with('client')->findOrFail($member->engagement_id);
        $day = (int) ($request->query('day') ?: $this->fieldWork->ensureState($engagement)->current_day);
        $payload = $this->stageReports->build($engagement, $day, $lang);

        return response()->json(['data' => $payload]);
    }

    public function stageReportHtml(Request $request): Response
    {
        $lang = $this->lang($request);
        $member = $this->requireMembership($request);
        $engagement = Engagement::query()->with('client')->findOrFail($member->engagement_id);
        $day = (int) ($request->query('day') ?: $this->fieldWork->ensureState($engagement)->current_day);
        $payload = $this->stageReports->build($engagement, $day, $lang);
        $html = $this->stageReports->renderHtml($payload);

        return response($html, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Content-Disposition' => 'inline; filename="stage-day-'.$day.'.html"',
        ]);
    }

    public function generateStageReport(Request $request): JsonResponse
    {
        $lang = $this->lang($request);
        $member = $this->requireMembership($request);
        abort_unless(
            in_array($member->field_role, ['project_manager', 'compliance_officer'], true)
            || $request->user()->hasRole('admin'),
            403
        );

        $engagement = Engagement::query()->findOrFail($member->engagement_id);
        $day = (int) ($request->input('day') ?: $this->fieldWork->ensureState($engagement)->current_day);
        $report = $this->stageReports->persist($engagement, $day, $lang, $request->user()->id);

        return response()->json([
            'data' => $report,
            'message' => $lang === 'ar'
                ? 'تم إنشاء التقرير المرحلي المهني.'
                : 'Rapport d’étape professionnel généré.',
        ], 201);
    }

    public function downloadStageReportFile(Request $request, string $reportId): Response
    {
        $member = $this->requireMembership($request);
        $report = \App\Models\Report::query()
            ->where('engagement_id', $member->engagement_id)
            ->findOrFail($reportId);
        abort_unless($report->storage_path, 404);
        $html = Storage::disk('local')->get($report->storage_path);

        return response($html, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Content-Disposition' => 'inline; filename="'.$report->reference.'.html"',
        ]);
    }

    private function requireMembership(Request $request)
    {
        $lang = $this->lang($request);
        $member = $this->fieldWork->membershipFor(
            $request->user(),
            $request->query('engagement_id')
        );
        abort_unless(
            $member,
            403,
            $lang === 'ar' ? 'لا يوجد تعيين ميداني لهذا المستخدم.' : 'Aucune affectation terrain pour cet utilisateur.'
        );

        return $member;
    }

    private function ownedTask(Request $request, string $taskId): FieldTask
    {
        $item = FieldTask::query()->withCount('proofs')->findOrFail($taskId);
        $isPm = $this->fieldWork->membershipFor($request->user(), $item->engagement_id)?->field_role === 'project_manager';
        $isOwner = $item->assigned_user_id === $request->user()->id;
        abort_unless($isOwner || $isPm || $request->user()->hasRole('admin'), 403);

        return $item;
    }

    private function lang(Request $request): string
    {
        $lang = strtolower((string) $request->query('lang', 'fr'));

        return in_array($lang, ['fr', 'ar'], true) ? $lang : 'fr';
    }

    private function localizeRemaining(array $remaining, string $lang): array
    {
        $remaining['by_role'] = collect($remaining['by_role'] ?? [])
            ->map(function ($group) use ($lang) {
                $group['role_label'] = FieldPlaybookI18n::roleLabel((string) $group['role'], $lang);
                $group['tasks'] = collect($group['tasks'] ?? [])
                    ->map(fn ($task) => FieldPlaybookI18n::localize($task, $lang))
                    ->values()
                    ->all();

                return $group;
            })
            ->values()
            ->all();

        return $remaining;
    }
}
