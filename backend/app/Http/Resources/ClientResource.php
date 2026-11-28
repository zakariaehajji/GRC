<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Client */
class ClientResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'company_name' => $this->company_name,
            'legal_name' => $this->legal_name,
            'industry' => $this->industry,
            'country' => $this->country,
            'city' => $this->city,
            'address' => $this->address,
            'website' => $this->website,
            'company_size' => $this->company_size,
            'employee_count' => $this->employee_count,
            'main_contact_name' => $this->main_contact_name,
            'email' => $this->email,
            'telephone' => $this->telephone,
            'description' => $this->description,
            'business_activities' => $this->business_activities,
            'status' => $this->status,
            'created_by' => $this->created_by,
            'engagements_count' => $this->whenCounted('engagements'),
            'contacts' => ClientContactResource::collection($this->whenLoaded('contacts')),
            'departments' => $this->whenLoaded('departments'),
            'locations' => $this->whenLoaded('locations'),
            'engagements' => EngagementResource::collection($this->whenLoaded('engagements')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
