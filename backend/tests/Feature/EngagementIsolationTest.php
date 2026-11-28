<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Client;
use App\Models\Document;
use App\Models\Engagement;
use App\Models\Evidence;
use App\Models\Risk;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EngagementIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    private function actingConsultant(): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::query()->where('name', 'consultant')->value('id'));
        $user->load('roles.permissions');
        Sanctum::actingAs($user);

        return $user;
    }

    public function test_assets_do_not_leak_across_engagements(): void
    {
        $user = $this->actingConsultant();
        $clientA = Client::factory()->create(['created_by' => $user->id, 'company_name' => 'Client A']);
        $clientB = Client::factory()->create(['created_by' => $user->id, 'company_name' => 'Client B']);

        $engA = Engagement::factory()->create([
            'client_id' => $clientA->id,
            'consultant_id' => $user->id,
            'created_by' => $user->id,
            'reference' => 'ENG-2026-0101',
        ]);
        $engB = Engagement::factory()->create([
            'client_id' => $clientB->id,
            'consultant_id' => $user->id,
            'created_by' => $user->id,
            'reference' => 'ENG-2026-0102',
        ]);

        $asset = Asset::query()->create([
            'client_id' => $clientA->id,
            'engagement_id' => $engA->id,
            'reference' => 'AST-ISO1',
            'name' => 'ERP Server',
            'category' => 'server',
            'owner_name' => 'IT',
            'criticality' => 'high',
            'lifecycle_status' => 'active',
        ]);

        $this->getJson("/api/v1/engagements/{$engB->id}/assets")
            ->assertOk()
            ->assertJsonMissing(['id' => $asset->id]);

        $this->getJson("/api/v1/engagements/{$engA->id}/assets")
            ->assertOk()
            ->assertJsonFragment(['id' => $asset->id]);

        $this->getJson("/api/v1/engagements/{$engB->id}/assets/{$asset->id}")
            ->assertNotFound();
    }

    public function test_evidence_download_is_scoped_to_owning_engagement(): void
    {
        $user = $this->actingConsultant();
        $clientA = Client::factory()->create(['created_by' => $user->id]);
        $clientB = Client::factory()->create(['created_by' => $user->id]);

        $engA = Engagement::factory()->create([
            'client_id' => $clientA->id,
            'consultant_id' => $user->id,
            'created_by' => $user->id,
            'reference' => 'ENG-2026-0201',
        ]);
        $engB = Engagement::factory()->create([
            'client_id' => $clientB->id,
            'consultant_id' => $user->id,
            'created_by' => $user->id,
            'reference' => 'ENG-2026-0202',
        ]);

        $document = Document::query()->create([
            'client_id' => $clientA->id,
            'engagement_id' => $engA->id,
            'reference' => 'DOC-TEST01',
            'name' => 'policy.pdf',
            'category' => 'evidence',
            'uploaded_by' => $user->id,
            'confidentiality_level' => 'confidential',
            'review_status' => 'pending',
        ]);

        $evidence = Evidence::query()->create([
            'document_id' => $document->id,
            'client_id' => $clientA->id,
            'engagement_id' => $engA->id,
            'title' => 'Policy pack',
            'status' => 'collected',
        ]);

        $this->getJson("/api/v1/engagements/{$engB->id}/evidence/{$evidence->id}/download")
            ->assertNotFound();

        $this->getJson("/api/v1/engagements/{$engA->id}/evidence")
            ->assertOk()
            ->assertJsonFragment(['id' => $evidence->id]);
    }

    public function test_risks_do_not_leak_across_clients(): void
    {
        $user = $this->actingConsultant();
        $clientA = Client::factory()->create(['created_by' => $user->id]);
        $clientB = Client::factory()->create(['created_by' => $user->id]);

        $engA = Engagement::factory()->create([
            'client_id' => $clientA->id,
            'consultant_id' => $user->id,
            'created_by' => $user->id,
            'reference' => 'ENG-2026-0301',
        ]);
        $engB = Engagement::factory()->create([
            'client_id' => $clientB->id,
            'consultant_id' => $user->id,
            'created_by' => $user->id,
            'reference' => 'ENG-2026-0302',
        ]);

        $risk = Risk::query()->create([
            'client_id' => $clientA->id,
            'engagement_id' => $engA->id,
            'reference' => 'RSK-0001',
            'title' => 'Ransomware on OT',
            'description' => 'Isolation test risk',
            'risk_category' => 'cyber',
            'likelihood' => 4,
            'impact' => 5,
            'inherent_score' => 20,
            'residual_score' => 12,
            'status' => 'open',
        ]);

        $listB = $this->getJson("/api/v1/engagements/{$engB->id}/risks")->assertOk()->json('data.risks');
        $this->assertFalse(collect($listB)->contains('id', $risk->id));

        $listA = $this->getJson("/api/v1/engagements/{$engA->id}/risks")->assertOk()->json('data.risks');
        $this->assertTrue(collect($listA)->contains('id', $risk->id));
    }
}
