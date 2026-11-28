<?php

namespace App\Services;

use App\Models\Engagement;
use App\Models\EngagementFieldMember;
use App\Models\EngagementFieldState;
use App\Models\FieldPlaybookTask;
use App\Models\FieldTask;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class FieldWorkService
{
    public const ROLES = [
        'project_manager' => 'GRC Project Manager',
        'asset_manager' => 'IT Asset Manager',
        'security_auditor' => 'Security Auditor',
        'risk_manager' => 'Risk Manager',
        'compliance_officer' => 'Compliance & Documentation Officer',
    ];

    public function ensureState(Engagement $engagement): EngagementFieldState
    {
        return EngagementFieldState::query()->firstOrCreate(
            ['engagement_id' => $engagement->id],
            [
                'current_day' => 1,
                'day_started_on' => now()->toDateString(),
                'status' => 'active',
            ]
        );
    }

    public function membershipFor(User $user, ?string $engagementId = null): ?EngagementFieldMember
    {
        return EngagementFieldMember::query()
            ->with(['engagement.client'])
            ->where('user_id', $user->id)
            ->where('is_active', true)
            ->when($engagementId, fn ($q) => $q->where('engagement_id', $engagementId))
            ->orderByDesc('updated_at')
            ->first();
    }

    public function generateDay(Engagement $engagement, int $day): Collection
    {
        $members = EngagementFieldMember::query()
            ->where('engagement_id', $engagement->id)
            ->where('is_active', true)
            ->get()
            ->keyBy('field_role');

        $templates = FieldPlaybookTask::query()
            ->where('is_active', true)
            ->where('day_number', $day)
            ->orderBy('sort_order')
            ->get();

        $created = collect();

        DB::transaction(function () use ($templates, $members, $engagement, $day, &$created) {
            foreach ($templates as $template) {
                $member = $members->get($template->field_role);
                if (! $member) {
                    continue;
                }

                $task = FieldTask::query()->firstOrCreate(
                    [
                        'engagement_id' => $engagement->id,
                        'code' => $template->code,
                        'day_number' => $day,
                        'assigned_user_id' => $member->user_id,
                    ],
                    [
                        'playbook_task_id' => $template->id,
                        'field_role' => $template->field_role,
                        'title' => $template->title,
                        'module_target' => $template->module_target,
                        'objective' => $template->objective,
                        'method' => $template->method,
                        'checklist' => $template->checklist,
                        'expected_proofs' => $template->expected_proofs,
                        'system_inputs' => $template->system_inputs,
                        'estimated_minutes' => $template->estimated_minutes,
                        'status' => 'todo',
                        'checklist_progress' => collect($template->checklist ?? [])
                            ->mapWithKeys(fn ($item, $i) => [(string) $i => false])
                            ->all(),
                    ]
                );

                $created->push($task);
            }
        });

        return $created;
    }

    public function ensureTodayTasks(Engagement $engagement, User $user): Collection
    {
        $state = $this->ensureState($engagement);
        $this->generateDay($engagement, (int) $state->current_day);

        $member = EngagementFieldMember::query()
            ->where('engagement_id', $engagement->id)
            ->where('user_id', $user->id)
            ->where('is_active', true)
            ->first();

        if (! $member) {
            return collect();
        }

        return FieldTask::query()
            ->withCount('proofs')
            ->where('engagement_id', $engagement->id)
            ->where('assigned_user_id', $user->id)
            ->where('day_number', $state->current_day)
            ->orderBy('title')
            ->get();
    }

    public function remainingWork(Engagement $engagement): array
    {
        $state = $this->ensureState($engagement);

        $open = FieldTask::query()
            ->where('engagement_id', $engagement->id)
            ->where('day_number', '<=', $state->current_day)
            ->whereIn('status', ['todo', 'in_progress', 'blocked'])
            ->orderBy('day_number')
            ->orderBy('field_role')
            ->get();

        $byRole = $open->groupBy('field_role')->map(fn (Collection $items) => [
            'role' => $items->first()->field_role,
            'role_label' => self::ROLES[$items->first()->field_role] ?? $items->first()->field_role,
            'count' => $items->count(),
            'tasks' => $items->map(fn (FieldTask $t) => [
                'id' => $t->id,
                'day_number' => $t->day_number,
                'code' => $t->code,
                'title' => $t->title,
                'status' => $t->status,
                'module_target' => $t->module_target,
            ])->values(),
        ])->values();

        $maxDay = (int) FieldPlaybookTask::query()->max('day_number');

        return [
            'current_day' => $state->current_day,
            'max_day' => $maxDay,
            'open_count' => $open->count(),
            'by_role' => $byRole,
            'ready_to_advance' => $open->where('day_number', $state->current_day)->isEmpty()
                && $state->current_day < $maxDay,
            'system_inputs_still_needed' => $open
                ->flatMap(fn (FieldTask $t) => $t->system_inputs ?? [])
                ->unique()
                ->values(),
        ];
    }

    public function advanceDay(Engagement $engagement): EngagementFieldState
    {
        $state = $this->ensureState($engagement);
        $maxDay = (int) FieldPlaybookTask::query()->max('day_number');

        $openToday = FieldTask::query()
            ->where('engagement_id', $engagement->id)
            ->where('day_number', $state->current_day)
            ->whereIn('status', ['todo', 'in_progress', 'blocked'])
            ->count();

        if ($openToday > 0) {
            abort(422, "Complete or close remaining Day {$state->current_day} tasks before advancing ({$openToday} open).");
        }

        if ($state->current_day >= $maxDay) {
            $state->update(['status' => 'completed']);

            return $state->fresh();
        }

        $state->update([
            'current_day' => $state->current_day + 1,
            'day_started_on' => now()->toDateString(),
            'status' => 'active',
        ]);

        $this->generateDay($engagement, (int) $state->fresh()->current_day);

        return $state->fresh();
    }

    public function progress(Engagement $engagement): array
    {
        $state = $this->ensureState($engagement);
        $tasks = FieldTask::query()
            ->with('assignee:id,name,email')
            ->where('engagement_id', $engagement->id)
            ->where('day_number', $state->current_day)
            ->orderBy('field_role')
            ->get();

        $members = EngagementFieldMember::query()
            ->with('user:id,name,email')
            ->where('engagement_id', $engagement->id)
            ->get();

        return [
            'state' => $state,
            'members' => $members,
            'tasks' => $tasks,
            'summary' => [
                'total' => $tasks->count(),
                'todo' => $tasks->where('status', 'todo')->count(),
                'in_progress' => $tasks->where('status', 'in_progress')->count(),
                'done' => $tasks->where('status', 'done')->count(),
                'blocked' => $tasks->where('status', 'blocked')->count(),
            ],
            'remaining' => $this->remainingWork($engagement),
        ];
    }
}
