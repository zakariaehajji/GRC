<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Engagement */
class EngagementResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'client_id' => $this->client_id,
            'reference' => $this->reference,
            'title' => $this->title,
            'engagement_type' => $this->engagement_type,
            'description' => $this->description,
            'objectives' => $this->objectives,
            'scope' => $this->scope,
            'exclusions' => $this->exclusions,
            'start_date' => $this->start_date?->toDateString(),
            'expected_end_date' => $this->expected_end_date?->toDateString(),
            'actual_end_date' => $this->actual_end_date?->toDateString(),
            'consultant_id' => $this->consultant_id,
            'methodology' => $this->methodology,
            'selected_frameworks' => $this->selected_frameworks ?? [],
            'status' => $this->status,
            'created_by' => $this->created_by,
            'client' => new ClientResource($this->whenLoaded('client')),
            'consultant' => new UserResource($this->whenLoaded('consultant')),
            'stakeholders' => EngagementStakeholderResource::collection($this->whenLoaded('stakeholders')),
            'milestones' => EngagementMilestoneResource::collection($this->whenLoaded('milestones')),
            'milestones_count' => $this->whenCounted('milestones'),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
