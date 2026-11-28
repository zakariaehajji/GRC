<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\EngagementStakeholder */
class EngagementStakeholderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'engagement_id' => $this->engagement_id,
            'client_id' => $this->client_id,
            'name' => $this->name,
            'role' => $this->role,
            'email' => $this->email,
            'telephone' => $this->telephone,
            'organization' => $this->organization,
            'notes' => $this->notes,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
